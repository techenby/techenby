const MORPH_NAME = 'lightbox-photo'

// How long a click may wait on the full photo before opening without the morph.
const DECODE_WAIT_MS = 250

// Pull-to-close: how far a finger moves before it counts as a pull, and how far
// (or how fast, in px per ms) a released pull has to go to close the lightbox.
const PULL_START_PX = 10
const PULL_CLOSE_PX = 120
const PULL_CLOSE_VELOCITY = 0.5
const PULL_SETTLE_MS = 250

// A swipe between photos keeps scrolling after the finger lifts; don't let a pull start mid-fling.
const SCROLL_SETTLE_MS = 100

const prefersReducedMotion =() => document.documentElement.classList.contains('reduce-motion')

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

const isPageZoomed = () => (window.visualViewport?.scale ?? 1) > 1.01

/**
 * Drag a photo down on touch to close the lightbox, like a phone's photos app.
 * The photo follows the finger and shrinks while the backdrop and chrome fade
 * (styled from --lightbox-pull-progress, 0 → 1, in site.css).
 */
const setupPullToClose = ({ dialog, track, images, currentIndex, close }) => {
    let pull = null
    let lastScrollAt = 0
    let lastPullEndedAt = 0

    const isScrolling = () => performance.now() - lastScrollAt < SCROLL_SETTLE_MS

    const syncPageZoom = () => dialog.toggleAttribute('data-page-zoomed', isPageZoomed())

    const render = (dx, dy) => {
        const progress = Math.min(Math.max(dy, 0) / (window.innerHeight / 2), 1)

        // Pulling up instead of down gives a little, but resists.
        const offsetY = dy > 0 ? dy : dy / 4

        dialog.style.setProperty('--lightbox-pull-progress', progress)
        pull.image.style.transform = `translate(${dx}px, ${offsetY}px) scale(${1 - progress * 0.3})`
    }

    const settle = () => {
        const { image } = pull

        pull = null
        dialog.removeAttribute('data-pulling')
        dialog.setAttribute('data-pull-settling', '')
        dialog.style.setProperty('--lightbox-pull-progress', 0)
        image.style.transform = ''

        setTimeout(() => dialog.removeAttribute('data-pull-settling'), PULL_SETTLE_MS)
    }

    const reset = () => {
        pull = null
        dialog.removeAttribute('data-pulling')
        dialog.removeAttribute('data-pull-settling')
        dialog.style.removeProperty('--lightbox-pull-progress')
        images.forEach((image) => {
            image.style.transform = ''
        })
    }

    track.addEventListener('scroll', () => {
        lastScrollAt = performance.now()
    }, { passive: true })

    track.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'touch' || !event.isPrimary || pull || !dialog.open) {
            return
        }

        if (event.target.closest('button, a') || isPageZoomed() || isScrolling()) {
            return
        }

        pull = {
            pointerId: event.pointerId,
            image: images[currentIndex()],
            startX: event.clientX,
            startY: event.clientY,
            lastY: event.clientY,
            lastAt: event.timeStamp,
            dy: 0,
            velocity: 0,
            isActive: false,
        }
    })

    track.addEventListener('pointermove', (event) => {
        if (!pull || event.pointerId !== pull.pointerId) {
            return
        }

        const dx = event.clientX - pull.startX
        const dy = event.clientY - pull.startY

        if (!pull.isActive) {
            if (Math.hypot(dx, dy) < PULL_START_PX) {
                return
            }

            // Sideways (or upward) means a swipe between photos: leave it to the carousel.
            if (dy <= 0 || Math.abs(dx) > dy || isScrolling()) {
                pull = null

                return
            }

            pull.isActive = true
            dialog.removeAttribute('data-pull-settling')
            dialog.setAttribute('data-pulling', '')
        }

        pull.velocity = (event.clientY - pull.lastY) / Math.max(event.timeStamp - pull.lastAt, 1)
        pull.lastY = event.clientY
        pull.lastAt = event.timeStamp
        pull.dy = dy

        render(dx, dy)
    })

    track.addEventListener('pointerup', (event) => {
        if (!pull || event.pointerId !== pull.pointerId) {
            return
        }

        if (!pull.isActive) {
            pull = null

            return
        }

        lastPullEndedAt = performance.now()

        const isFlick = pull.velocity > PULL_CLOSE_VELOCITY && pull.dy > PULL_START_PX * 3

        if (pull.dy > PULL_CLOSE_PX || isFlick) {
            // Leave the photo where the finger let go, so the close morph flies it home from there.
            pull = null
            close()
        } else {
            settle()
        }
    })

    track.addEventListener('pointercancel', (event) => {
        if (pull?.pointerId !== event.pointerId) {
            return
        }

        if (pull.isActive) {
            settle()
        } else {
            pull = null
        }
    })

    // Lifting a finger after a pull can still fire a click, which would close the lightbox via the backdrop.
    dialog.addEventListener('click', (event) => {
        if (performance.now() - lastPullEndedAt < 400) {
            event.preventDefault()
            event.stopPropagation()
        }
    }, true)

    dialog.addEventListener('close', reset)

    // A pinch-zoomed page needs its vertical panning back (see the touch-action rules in site.css).
    window.visualViewport?.addEventListener('resize', syncPageZoom)
    syncPageZoom()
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

        // A photo past the grid's limit has a hidden thumb, so land on the last one that's shown (its "+N" tile).
        const thumb = thumbs[index]?.checkVisibility() ? thumbs[index] : thumbs.findLast((candidate) => candidate.checkVisibility())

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

    setupPullToClose({
        dialog,
        track: carousel.querySelector('[data-flux-carousel-track]'),
        images,
        currentIndex,
        close,
    })

    triggers.forEach((trigger, index) => {
        // Start fetching the full photo as soon as someone shows interest, so it's decoded by the click.
        trigger.addEventListener('pointerenter', () => loadImage(images[index]), { once: true })
        trigger.addEventListener('focus', () => loadImage(images[index]), { once: true })
        trigger.addEventListener('click', () => open(index))
    })
}
