<?xml version="1.0" encoding="UTF-8"?>
<!--
    Turns the Log's RSS feeds into a friendly "subscribe here" page when someone opens one in a browser.
    Feed readers ignore this file and read the XML as usual.
-->
<xsl:stylesheet version="1.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:atom="http://www.w3.org/2005/Atom">
    <xsl:output method="html" version="5.0" encoding="UTF-8" indent="yes" doctype-system="about:legacy-compat"/>

    <xsl:template match="/">
        <html lang="en">
            <head>
                <meta charset="utf-8"/>
                <meta name="viewport" content="width=device-width, initial-scale=1"/>
                <meta name="robots" content="noindex"/>
                <title><xsl:value-of select="rss/channel/title"/> · RSS feed</title>
                <link rel="icon" href="/favicon.svg" type="image/svg+xml"/>
                <link rel="preconnect" href="https://fonts.googleapis.com"/>
                <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin=""/>
                <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible+Next:ital,wght@0,200..800;1,200..800&amp;family=Recursive:wght@300..1000&amp;display=swap" rel="stylesheet"/>
                <style>
                    :root {
                        color-scheme: light dark;
                        --yellow: #FCF434;
                        --purple: #9C59D1;
                        --purple-text: #7A3FB0;
                        --black: #2C2C2C;
                        --page: #fafafa;
                        --card: #ffffff;
                        --ink: #27272a;
                        --muted: #52525b;
                        --faint: #71717a;
                        --line: rgb(9 9 11 / 0.1);
                        --stripe-edge: transparent;
                    }

                    @media (prefers-color-scheme: dark) {
                        :root {
                            --purple-text: #B98AE6;
                            --page: #18181b;
                            --card: #27272a;
                            --ink: #ffffff;
                            --muted: #d4d4d8;
                            --faint: #a1a1aa;
                            --line: rgb(255 255 255 / 0.1);
                            --stripe-edge: rgb(255 255 255 / 0.12);
                        }
                    }

                    *, *::before, *::after { box-sizing: border-box; }

                    body {
                        margin: 0;
                        min-height: 100dvh;
                        padding-left: 20px;
                        background-color: var(--page);
                        background-image:
                            linear-gradient(to left, var(--stripe-edge) 1px, transparent 1px),
                            linear-gradient(to right, var(--yellow) 0 5px, #fff 5px 10px, var(--purple) 10px 15px, var(--black) 15px 20px);
                        background-repeat: no-repeat;
                        background-size: 20px 100%;
                        color: var(--ink);
                        font-family: "Atkinson Hyperlegible Next", ui-sans-serif, system-ui, sans-serif;
                        line-height: 1.6;
                    }

                    main {
                        max-width: 44rem;
                        margin: 0 auto;
                        padding: 3.5rem 1.5rem 5rem;
                    }

                    h1, h2 {
                        font-family: "Recursive", ui-sans-serif, system-ui, sans-serif;
                        font-weight: 600;
                        letter-spacing: -0.02em;
                        line-height: 1.15;
                        text-wrap: balance;
                    }

                    h1 { margin: 0.5rem 0 1rem; font-size: clamp(2.25rem, 6vw, 3rem); }
                    h2 { margin: 3rem 0 1rem; font-size: 1.5rem; }

                    a { color: inherit; text-decoration-color: var(--purple); text-decoration-thickness: 3px; text-underline-offset: 5px; }
                    a:hover { color: var(--purple-text); }

                    .eyebrow {
                        display: inline-flex;
                        align-items: center;
                        gap: 0.5rem;
                        margin: 0;
                        color: var(--purple-text);
                        font-size: 0.8125rem;
                        font-weight: 700;
                        letter-spacing: 0.08em;
                        text-transform: uppercase;
                    }

                    .lede { margin: 0; max-width: 60ch; color: var(--muted); font-size: 1.125rem; text-wrap: pretty; }

                    .subscribe {
                        margin-top: 2rem;
                        padding: 1.25rem 1.5rem;
                        border: 1px solid var(--line);
                        border-radius: 0.75rem;
                        background: var(--card);
                    }

                    .subscribe p { margin: 0; color: var(--muted); }

                    .feed-url {
                        display: block;
                        margin: 0.75rem 0;
                        padding: 0.625rem 0.875rem;
                        border-radius: 0.5rem;
                        background: var(--page);
                        color: var(--ink);
                        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                        font-size: 0.9375rem;
                        overflow-wrap: anywhere;
                    }

                    ol { margin: 0; padding: 0; list-style: none; }

                    li { padding: 1.25rem 0; border-top: 1px solid var(--line); }
                    li:last-child { border-bottom: 1px solid var(--line); }

                    .meta { margin: 0 0 0.25rem; color: var(--faint); font-size: 0.875rem; }
                    .meta strong { color: var(--purple-text); font-weight: 700; }

                    .item-title { margin: 0; font-size: 1.125rem; font-weight: 700; }
                    .item-title a { text-decoration: none; }
                    .item-title a:hover { text-decoration: underline; text-decoration-color: var(--purple); }

                    .summary { margin: 0.375rem 0 0; color: var(--muted); text-wrap: pretty; }

                    footer { margin-top: 2.5rem; color: var(--faint); font-size: 0.9375rem; }
                </style>
            </head>
            <body>
                <main>
                    <p class="eyebrow">RSS feed</p>
                    <h1><xsl:value-of select="rss/channel/title"/></h1>
                    <p class="lede"><xsl:value-of select="rss/channel/description"/></p>

                    <section class="subscribe" aria-labelledby="subscribe-heading">
                        <p id="subscribe-heading"><strong>This is a web feed.</strong> Copy this address into your feed reader to follow along:</p>
                        <code class="feed-url"><xsl:value-of select="rss/channel/atom:link[@rel='self']/@href"/></code>
                        <p>New to feeds? <a href="https://aboutfeeds.com/">About Feeds</a> explains what they are and how to pick a reader.</p>
                    </section>

                    <h2>Latest</h2>
                    <ol>
                        <xsl:for-each select="rss/channel/item">
                            <li>
                                <p class="meta">
                                    <xsl:if test="category">
                                        <strong><xsl:value-of select="category"/></strong>
                                    </xsl:if>
                                    <xsl:if test="category and pubDate"> · </xsl:if>
                                    <xsl:if test="pubDate">
                                        <!-- RFC 2822 dates read "Sat, 12 Sep 2026 00:00:00 +0000": keep the day, month and year. -->
                                        <time><xsl:value-of select="substring(pubDate, 6, 11)"/></time>
                                    </xsl:if>
                                </p>
                                <h3 class="item-title">
                                    <a href="{link}"><xsl:value-of select="title"/></a>
                                </h3>
                                <xsl:if test="description">
                                    <p class="summary"><xsl:value-of select="description"/></p>
                                </xsl:if>
                            </li>
                        </xsl:for-each>
                    </ol>

                    <footer>
                        <a href="{rss/channel/link}">Read it all on techenby.com</a>
                    </footer>
                </main>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>
