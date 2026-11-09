const MORPH_NAME = 'lightbox-photo'

// How long a click may wait on the full photo before opening without the morph.
const DECODE_WAIT_MS = 250

const prefersReducedMotion = () => document.documentElement.classList.contains('reduce-motion')

const canMorph = () => typeof document.startViewTransition === 'function' && !prefersReducedMotion()

const isOnScreen = (element) => {
    const rect = element.getBoundingClientRect()

    return rect.width > 0 && rect.bottom > 0 && rect.right > 0 && rect.top < window.innerHeight && rect.left < window.innerWidth
}

const isDecoded = (image) => image.complete && image.naturalWidth > 0

const loadImage = (image) => {
    image.loading = 'eager'
}

const waitForImage = async (image) => {
    loadImage(image)

    await Promise.race([
        image.decode().catch(() => {}),
        new Promise((resolve) => setTimeout(resolve, DECODE_WAIT_MS)),
    ])

    return isDecoded(image)
}

/**
 * Morph one element into another with a shared-element view transition.
 * `update` swaps the page from the `from` state to the `to` state.
 */
const morph = (direction, from, to, focus, update) => {
    const root = document.documentElement

    root.dataset.lightboxMorph = direction
    root.style.setProperty('--lightbox-focus', focus)
    from.style.viewTransitionName = MORPH_NAME

    const transition = document.startViewTransition(async () => {
        from.style.viewTransitionName = ''
        await update()
        to.style.viewTransitionName = MORPH_NAME
    })

    return transition.finished.catch(() => {}).finally(() => {
        from.style.viewTransitionName = ''
        to.style.viewTransitionName = ''
        delete root.dataset.lightboxMorph
        root.style.removeProperty('--lightbox-focus')
    })
}

export const mountLightbox = (lightbox) => {
    const dialog = lightbox.querySelector('dialog')
    const carousel = lightbox.querySelector('[data-lightbox-carousel]')
    const triggers = Array.from(lightbox.querySelectorAll('[data-lightbox-trigger]'))
    const thumbs = Array.from(lightbox.querySelectorAll('[data-lightbox-thumb]'))
    const slides = Array.from(lightbox.querySelectorAll('[data-lightbox-slide]'))
    const images = Array.from(lightbox.querySelectorAll('[data-lightbox-image]'))

    if (!dialog || !carousel || slides.length === 0) {
        return
    }

    const closeDialog = dialog.close.bind(dialog)
    let isOpening = false
    let isClosing = false

    const currentIndex = () => {
        const index = carousel.calculateCurrentIndex?.() ?? slides.findIndex((slide) => slide.hasAttribute('data-selected'))

        return Math.max(0, index)
    }

    const show = (index) => {
        dialog.showModal()
        slides[index].scrollIntoView({ block: 'nearest', inline: 'start', behavior: 'instant' })
    }

    const open = async (index) => {
        if (dialog.open || isOpening) {
            return
        }

        const thumb = thumbs[index]
        const image = images[index]

        if (!canMorph() || !isOnScreen(thumb)) {
            show(index)

            return
        }

        isOpening = true

        if (await waitForImage(image)) {
            await morph('open', thumb, image, thumb.dataset.focus, () => show(index))
        } else {
            show(index)
        }

        isOpening = false
    }

    const close = async (...args) => {
        if (!dialog.open || isClosing) {
            return
        }

        const index = currentIndex()
        const image = images[index]
        const thumb = thumbs[index]

        if (!canMorph() || !thumb || !isDecoded(image)) {
            closeDialog(...args)

            return
        }

        isClosing = true

        await morph('close', image, thumb, thumb.dataset.focus, async () => {
            closeDialog(...args)

            // Let Flux release its scroll lock (a mutation observer microtask) before scrolling the page.
            await null

            // Bring the photo you ended on into view in the page carousel, so there's somewhere to land.
            thumb.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'instant' })
        })

        isClosing = false
    }

    // Flux closes the dialog through dialog.close() for its close button, backdrop click, and modal-close
    // events, so routing that one method through the morph covers every way out.
    dialog.close = close

    // Escape closes a modal dialog natively without calling close(), so take it over when the browser lets us.
    dialog.addEventListener('cancel', (event) => {
        if (event.isTrusted && event.cancelable) {
            event.preventDefault()
            close()
        }
    })

    triggers.forEach((trigger, index) => {
        // Start fetching the full photo as soon as someone shows interest, so it's decoded by the click.
        trigger.addEventListener('pointerenter', () => loadImage(images[index]), { once: true })
        trigger.addEventListener('focus', () => loadImage(images[index]), { once: true })
        trigger.addEventListener('click', () => open(index))
    })
}
