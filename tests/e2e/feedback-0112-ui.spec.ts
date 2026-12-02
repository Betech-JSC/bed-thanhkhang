import { test, expect, Page, Locator } from '@playwright/test';
import * as fs from 'fs';
import * as path from 'path';

const SCREENSHOT_DIR =
    process.env.QA_SCREENSHOT_DIR ||
    'C:\\Users\\tu\\.gemini\\antigravity\\brain\\bb4dfd9e-2c4e-469e-9fe0-044cbf2905d1\\scratch\\feedback-0112-qa-option-b';

const FALLBACK_POST_PATH = '/tin-tuc/ung-dung-xich-tai-cong-nghiep-chon-dung-loai-cho-tung-day-chuyen';
const FALLBACK_PRODUCT_PATH = '/san-pham/xich-bac-thang-cuon-thuong-mai-tl133';

// 1x1 valid transparent PNG bytes
const MOCK_PNG_BUFFER = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    'base64'
);
const MOCK_STEP_BUFFER = Buffer.from('ISO-10303-21;\nHEADER;\nENDSEC;\nDATA;\nENDSEC;\nEND-ISO-10303-21;\n');

interface Box {
    x: number;
    y: number;
    width: number;
    height: number;
}

interface Point {
    x: number;
    y: number;
}

function ensureScreenshotDir(): void {
    fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

function shotPath(filename: string): string {
    ensureScreenshotDir();
    return path.join(SCREENSHOT_DIR, filename);
}

function attachErrorListeners(page: Page): { errors: string[]; reset: () => void } {
    const errors: string[] = [];
    page.on('pageerror', (err) => {
        errors.push(`pageerror: ${err.message}`);
    });
    page.on('requestfailed', (req) => {
        errors.push(`requestfailed: ${req.url()} (${req.failure()?.errorText || 'unknown'})`);
    });
    page.on('console', (msg) => {
        if (msg.type() === 'error') {
            errors.push(`console.error: ${msg.text()}`);
        }
    });
    return {
        errors,
        reset: () => {
            errors.length = 0;
        },
    };
}

async function waitForPageReady(page: Page): Promise<void> {
    await page.waitForLoadState('domcontentloaded');
    await page.waitForLoadState('networkidle');
    await page.evaluate(() => document.fonts.ready);
}

async function assertNoHorizontalOverflow(page: Page, label: string): Promise<void> {
    const metrics = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        clientWidth: document.documentElement.clientWidth,
        innerWidth: window.innerWidth,
    }));
    expect(
        metrics.scrollWidth,
        `[${label}] scrollWidth (${metrics.scrollWidth}) <= innerWidth (${metrics.innerWidth})`
    ).toBeLessThanOrEqual(metrics.innerWidth);
}

async function resolveDynamicSlugs(page: Page): Promise<{ postPath: string; productPath: string }> {
    let postPath = FALLBACK_POST_PATH;
    let productPath = FALLBACK_PRODUCT_PATH;

    await page.goto('/tin-tuc', { waitUntil: 'domcontentloaded' });
    await waitForPageReady(page);
    const firstPostHref = await page.evaluate(() => {
        const anchors = Array.from(document.querySelectorAll('a[href*="/tin-tuc/"]'));
        for (const a of anchors) {
            const href = a.getAttribute('href') || '';
            try {
                const pathname = new URL(href, window.location.origin).pathname;
                if (pathname.startsWith('/tin-tuc/') && pathname.length > '/tin-tuc/'.length) {
                    return pathname;
                }
            } catch {
                // ignore
            }
        }
        return null;
    });
    if (firstPostHref) {
        postPath = firstPostHref;
    }

    const prodResp = await page.goto(FALLBACK_PRODUCT_PATH, { waitUntil: 'domcontentloaded' });
    if (!prodResp || prodResp.status() >= 400) {
        await page.goto('/san-pham', { waitUntil: 'domcontentloaded' });
        await waitForPageReady(page);
        const firstProductHref = await page.evaluate(() => {
            const anchors = Array.from(document.querySelectorAll('a[href*="/san-pham/"]'));
            for (const a of anchors) {
                const href = a.getAttribute('href') || '';
                try {
                    const pathname = new URL(href, window.location.origin).pathname;
                    if (pathname.startsWith('/san-pham/') && pathname.length > '/san-pham/'.length) {
                        return pathname;
                    }
                } catch {
                    // ignore
                }
            }
            return null;
        });
        if (firstProductHref) {
            productPath = firstProductHref;
        }
    }

    return { postPath, productPath };
}

async function locateDarkCtaBanner(page: Page): Promise<Locator> {
    const docBanner = page.locator('#documents-cta-section');
    if ((await docBanner.count()) > 0) {
        return docBanner.first();
    }
    const prodBanner = page.locator('#product-cta-section');
    if ((await prodBanner.count()) > 0) {
        return prodBanner.first();
    }
    return page.locator('div.relative.w-full.overflow-hidden.bg-dark:has(.cta-texture)').first();
}

async function waitForImagesInContainer(container: Locator): Promise<void> {
    const handle = await container.elementHandle();
    if (!handle) return;
    await container.page().waitForFunction(
        (el) => {
            const imgs = Array.from(el.querySelectorAll('img'));
            return imgs.every((img) => {
                const style = getComputedStyle(img);
                const parentStyle = img.parentElement ? getComputedStyle(img.parentElement) : null;
                if (
                    style.display === 'none' ||
                    style.visibility === 'hidden' ||
                    parentStyle?.display === 'none'
                ) {
                    return true;
                }
                const wrap = img.closest('.cta-texture, div[aria-hidden="true"]');
                if (wrap && getComputedStyle(wrap).display === 'none') {
                    return true;
                }
                return img.complete && img.naturalWidth > 0;
            });
        },
        handle,
        { timeout: 10000 }
    );
}

async function verifyCtaBannerSmokeOnRoute(
    page: Page,
    routePath: string,
    vp: { width: number; height: number; label: string },
    errorTracker: { errors: string[]; reset: () => void },
    screenshotName?: string
): Promise<void> {
    errorTracker.reset();
    await page.setViewportSize({ width: vp.width, height: vp.height });
    const response = await page.goto(routePath, { waitUntil: 'domcontentloaded' });
    expect(response?.status(), `[${vp.label} ${routePath}] HTTP status`).toBeLessThan(400);
    await waitForPageReady(page);

    const banner = await locateDarkCtaBanner(page);
    await expect(banner, `[${vp.label} ${routePath}] dark CTA banner visible`).toBeVisible();
    await banner.scrollIntoViewIfNeeded();
    await page.waitForTimeout(200);
    await waitForImagesInContainer(banner);

    await assertNoHorizontalOverflow(page, `${vp.label} ${routePath}`);

    const bannerBox = await banner.boundingBox();
    expect(bannerBox, `[${vp.label} ${routePath}] banner boundingBox`).not.toBeNull();
    expect(bannerBox!.height, `[${vp.label} ${routePath}] banner height > 200px`).toBeGreaterThan(200);

    const ctaCheck = await banner.evaluate((el) => {
        const imgs = Array.from(el.querySelectorAll('img')).map((img) => {
            const imgStyle = getComputedStyle(img);
            const hiddenByAncestors = (() => {
                let cur: HTMLElement | null = img;
                while (cur && cur !== el) {
                    const s = getComputedStyle(cur);
                    if (s.display === 'none' || s.visibility === 'hidden') return true;
                    cur = cur.parentElement;
                }
                return false;
            })();
            return {
                src: img.getAttribute('src') || '',
                visible: !hiddenByAncestors && imgStyle.display !== 'none',
                complete: img.complete,
                naturalWidth: img.naturalWidth,
            };
        });

        const heading = el.querySelector('h2');
        const headingRect = heading?.getBoundingClientRect();
        const actions = Array.from(el.querySelectorAll('a, button')).filter((node) => {
            const r = node.getBoundingClientRect();
            return r.width > 0 && r.height > 0 && getComputedStyle(node).display !== 'none';
        });

        return {
            imgs,
            hasHeading: Boolean(heading && (heading.textContent || '').trim().length > 0),
            headingVisible: Boolean(headingRect && headingRect.width > 0 && headingRect.height > 0),
            visibleActionCount: actions.length,
        };
    });

    expect(ctaCheck.hasHeading, `[${vp.label} ${routePath}] CTA heading present`).toBe(true);
    expect(ctaCheck.headingVisible, `[${vp.label} ${routePath}] CTA heading visible`).toBe(true);
    expect(ctaCheck.visibleActionCount, `[${vp.label} ${routePath}] CTA action buttons/links visible`).toBeGreaterThan(0);

    for (const img of ctaCheck.imgs) {
        if (img.visible) {
            expect(img.complete, `[${vp.label} ${routePath}] visible img ${img.src} complete`).toBe(true);
            expect(img.naturalWidth, `[${vp.label} ${routePath}] visible img ${img.src} naturalWidth > 0`).toBeGreaterThan(0);
        }
    }

    console.log(
        `[CTA Smoke] ${vp.label} ${routePath}: banner=${bannerBox!.width.toFixed(1)}x${bannerBox!.height.toFixed(1)}, actions=${ctaCheck.visibleActionCount}, visibleImgs=${ctaCheck.imgs.filter((i) => i.visible).length}`
    );

    if (screenshotName) {
        await banner.screenshot({ path: shotPath(screenshotName) });
    }

    expect(
        errorTracker.errors,
        `[${vp.label} ${routePath}] Console/Page errors: ${errorTracker.errors.join(' | ')}`
    ).toEqual([]);
}

/**
 * Polygon clipping helper (Sutherland-Hodgman against axis-aligned clip rect)
 * used to verify visible masked chain region inside QuotePopupModal card bounds.
 */
function clipPolygonToBox(poly: Point[], clip: Box): Point[] {
    const edges: Array<{
        inside: (p: Point) => boolean;
        intersect: (a: Point, b: Point) => Point;
    }> = [
        {
            inside: (p) => p.x >= clip.x,
            intersect: (a, b) => {
                const t = (clip.x - a.x) / (b.x - a.x);
                return { x: clip.x, y: a.y + t * (b.y - a.y) };
            },
        },
        {
            inside: (p) => p.x <= clip.x + clip.width,
            intersect: (a, b) => {
                const t = (clip.x + clip.width - a.x) / (b.x - a.x);
                return { x: clip.x + clip.width, y: a.y + t * (b.y - a.y) };
            },
        },
        {
            inside: (p) => p.y >= clip.y,
            intersect: (a, b) => {
                const t = (clip.y - a.y) / (b.y - a.y);
                return { x: a.x + t * (b.x - a.x), y: clip.y };
            },
        },
        {
            inside: (p) => p.y <= clip.y + clip.height,
            intersect: (a, b) => {
                const t = (clip.y + clip.height - a.y) / (b.y - a.y);
                return { x: a.x + t * (b.x - a.x), y: clip.y + clip.height };
            },
        },
    ];

    let output = poly;
    for (const edge of edges) {
        const input = output;
        output = [];
        if (input.length === 0) break;
        let s = input[input.length - 1];
        for (const e of input) {
            if (edge.inside(e)) {
                if (!edge.inside(s)) {
                    output.push(edge.intersect(s, e));
                }
                output.push(e);
            } else if (edge.inside(s)) {
                output.push(edge.intersect(s, e));
            }
            s = e;
        }
    }
    return output;
}

function polygonArea(poly: Point[]): number {
    if (poly.length < 3) return 0;
    let sum = 0;
    for (let i = 0; i < poly.length; i++) {
        const j = (i + 1) % poly.length;
        sum += poly[i].x * poly[j].y - poly[j].x * poly[i].y;
    }
    return Math.abs(sum) / 2;
}

test.describe('Feedback 01/12/2026 UI Verification — Option B (fix-feedback-0112-ui)', () => {
    test.describe('Desktop & Tablet Suites', () => {
        test.beforeEach(async ({}, testInfo) => {
            test.skip(testInfo.project.name !== 'Desktop Chrome', 'Desktop & Tablet run on Desktop Chrome');
        });

        test('A. Dark CTA Banners Smoke & Layout Regression on Desktop 1440x900, 1366x768 & Tablet 768x1024', async ({
            page,
        }) => {
            test.setTimeout(150_000);
            const errorTracker = attachErrorListeners(page);
            const { postPath, productPath } = await resolveDynamicSlugs(page);

            const routes: Array<{ route: string; shot1440?: string; shot768?: string }> = [
                { route: '/tai-lieu', shot1440: 'cta-documents-1440.png' },
                { route: '/tai-lieu/thu-vien', shot1440: 'cta-documents-library-1440.png' },
                { route: '/tin-tuc', shot1440: 'cta-posts-index-1440.png', shot768: 'cta-posts-tablet-768.png' },
                { route: postPath, shot1440: 'cta-posts-show-1440.png' },
                { route: productPath, shot1440: 'cta-product-show-1440.png' },
                { route: '/lien-he', shot1440: 'cta-contact-1440.png' },
                { route: '/en/documents' },
                { route: '/en/posts' },
            ];

            for (const item of routes) {
                await verifyCtaBannerSmokeOnRoute(
                    page,
                    item.route,
                    { width: 1440, height: 900, label: '1440x900' },
                    errorTracker,
                    item.shot1440
                );
                await verifyCtaBannerSmokeOnRoute(
                    page,
                    item.route,
                    { width: 1366, height: 768, label: '1366x768' },
                    errorTracker
                );
                await verifyCtaBannerSmokeOnRoute(
                    page,
                    item.route,
                    { width: 768, height: 1024, label: '768x1024' },
                    errorTracker,
                    item.shot768
                );
            }
        });

        test('B1. QuotePopupModal Top Alignment, Bottom-Anchored Chain & Close Button (1440x900 & 1366x768, 0 vs 2 files)', async ({
            page,
        }) => {
            test.setTimeout(60_000);
            const errorTracker = attachErrorListeners(page);

            async function measureModalState() {
                return page.evaluate(() => {
                    const dialog = document.querySelector('[role="dialog"][aria-labelledby="quote-popup-title"]');
                    if (!dialog) return null;
                    const card = dialog.querySelector('div[class*="rounded-cta"]');
                    const title = dialog.querySelector('#quote-popup-title');
                    const leftCol = title?.closest('div[class*="lg:w-[372px]"]');
                    const form = dialog.querySelector('#quote-popup-form');
                    const rightFormCard = form?.parentElement;
                    const assuranceItems = Array.from(leftCol?.querySelectorAll('ul > li') || []);
                    const fourthItem = assuranceItems[3] || null;
                    const chainWrapBL = dialog.querySelector('.quote-chain-wrap--bottom-left');
                    const chainImgBL = dialog.querySelector('.quote-chain-img--bottom-left');
                    const closeBtn = Array.from(dialog.querySelectorAll('button[aria-label="Đóng"]')).find((b) => {
                        const rect = b.getBoundingClientRect();
                        return rect.width > 0 && rect.height > 0 && getComputedStyle(b).display !== 'none';
                    });

                    const cardRect = card?.getBoundingClientRect();
                    const titleRect = title?.getBoundingClientRect();
                    const leftColRect = leftCol?.getBoundingClientRect();
                    const rightCardRect = rightFormCard?.getBoundingClientRect();
                    const fourthRect = fourthItem?.getBoundingClientRect();
                    const chainWrapRect = chainWrapBL?.getBoundingClientRect();
                    const chainWrapStyle = chainWrapBL ? getComputedStyle(chainWrapBL) : null;

                    let maskedQuad: Point[] = [];
                    if (chainImgBL) {
                        const rect = chainImgBL.getBoundingClientRect();
                        const cx = rect.left + rect.width / 2;
                        const cy = rect.top + rect.height / 2;
                        const imgStyle = getComputedStyle(chainImgBL);
                        const w = parseFloat(imgStyle.width) || 798;
                        const h = parseFloat(imgStyle.height) || 266;
                        const maskPosParts = (imgStyle.webkitMaskPosition || imgStyle.maskPosition || '0px 81.216px')
                            .split(/\s+/)
                            .map((v) => parseFloat(v) || 0);
                        const maskYStart = Math.max(0, maskPosParts[1] ?? 81.216);

                        const rotEl = chainImgBL.parentElement;
                        const transformStr = rotEl ? getComputedStyle(rotEl).transform : 'none';
                        let cos = 1;
                        let sin = 0;
                        if (transformStr && transformStr !== 'none') {
                            const m = new DOMMatrix(transformStr);
                            cos = m.a;
                            sin = m.b;
                        }
                        const toViewport = (lx: number, ly: number): Point => {
                            const dx = lx - w / 2;
                            const dy = ly - h / 2;
                            return {
                                x: cx + dx * cos - dy * sin,
                                y: cy + dx * sin + dy * cos,
                            };
                        };
                        maskedQuad = [
                            toViewport(0, maskYStart),
                            toViewport(w, maskYStart),
                            toViewport(w, h),
                            toViewport(0, h),
                        ];
                    }

                    return {
                        cardBox: cardRect
                            ? { x: cardRect.x, y: cardRect.y, width: cardRect.width, height: cardRect.height }
                            : null,
                        titleBox: titleRect
                            ? { x: titleRect.x, y: titleRect.y, width: titleRect.width, height: titleRect.height }
                            : null,
                        leftColBox: leftColRect
                            ? { x: leftColRect.x, y: leftColRect.y, width: leftColRect.width, height: leftColRect.height }
                            : null,
                        rightFormBox: rightCardRect
                            ? {
                                  x: rightCardRect.x,
                                  y: rightCardRect.y,
                                  width: rightCardRect.width,
                                  height: rightCardRect.height,
                              }
                            : null,
                        fourthItemBox: fourthRect
                            ? { x: fourthRect.x, y: fourthRect.y, width: fourthRect.width, height: fourthRect.height }
                            : null,
                        chainWrapBox: chainWrapRect
                            ? {
                                  x: chainWrapRect.x,
                                  y: chainWrapRect.y,
                                  width: chainWrapRect.width,
                                  height: chainWrapRect.height,
                              }
                            : null,
                        chainWrapBottomCss: chainWrapStyle ? chainWrapStyle.bottom : '',
                        chainWrapTopCss: chainWrapStyle ? chainWrapStyle.top : '',
                        maskedQuad,
                        closeBtnBottom: closeBtn ? closeBtn.getBoundingClientRect().bottom : 9999,
                    };
                });
            }

            // 1) Laptop 1366x768 (empty state)
            await page.setViewportSize({ width: 1366, height: 768 });
            await page.goto('/', { waitUntil: 'domcontentloaded' });
            await waitForPageReady(page);
            await page.locator('header').getByRole('button', { name: 'Nhận báo giá' }).click();
            const dialog = page.locator('[role="dialog"][aria-labelledby="quote-popup-title"]');
            await expect(dialog).toBeVisible();
            await page.waitForTimeout(300);
            await waitForImagesInContainer(dialog);

            const m1366 = await measureModalState();
            expect(m1366).not.toBeNull();
            expect(m1366!.leftColBox).not.toBeNull();
            expect(m1366!.rightFormBox).not.toBeNull();
            expect(Math.abs(m1366!.leftColBox!.y - m1366!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(Math.abs(m1366!.titleBox!.y - m1366!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(m1366!.closeBtnBottom).toBeGreaterThan(0);
            expect(m1366!.closeBtnBottom).toBeLessThanOrEqual(768);
            expect(m1366!.chainWrapBottomCss).toBe('-200px');

            const visibleMasked1366 = clipPolygonToBox(m1366!.maskedQuad, m1366!.cardBox!);
            const overlap1366 = polygonArea(clipPolygonToBox(visibleMasked1366, m1366!.fourthItemBox!));
            console.log(
                `[QuoteModal 1366x768 empty] leftCol.y=${m1366!.leftColBox!.y.toFixed(1)}, title.y=${m1366!.titleBox!.y.toFixed(1)}, rightForm.y=${m1366!.rightFormBox!.y.toFixed(1)}, maskedOverlapWith4thItem=${overlap1366.toFixed(1)}, closeBtnBottom=${m1366!.closeBtnBottom.toFixed(1)}, bottomCss=${m1366!.chainWrapBottomCss}`
            );
            expect(overlap1366).toBe(0);
            await page.screenshot({ path: shotPath('quote-modal-1366-empty.png') });

            // Close and re-open at 1440x900
            await page.keyboard.press('Escape');
            await expect(dialog).not.toBeVisible();

            // 2) Desktop 1440x900 (empty state)
            await page.setViewportSize({ width: 1440, height: 900 });
            await page.waitForTimeout(150);
            await page.locator('header').getByRole('button', { name: 'Nhận báo giá' }).click();
            await expect(dialog).toBeVisible();
            await page.waitForTimeout(300);
            await waitForImagesInContainer(dialog);

            const m1440Empty = await measureModalState();
            expect(m1440Empty).not.toBeNull();
            expect(Math.abs(m1440Empty!.leftColBox!.y - m1440Empty!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(Math.abs(m1440Empty!.titleBox!.y - m1440Empty!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(m1440Empty!.chainWrapBottomCss).toBe('-200px');

            const visibleMasked1440Empty = clipPolygonToBox(m1440Empty!.maskedQuad, m1440Empty!.cardBox!);
            const overlap1440Empty = polygonArea(
                clipPolygonToBox(visibleMasked1440Empty, m1440Empty!.fourthItemBox!)
            );
            console.log(
                `[QuoteModal 1440x900 empty] leftCol.y=${m1440Empty!.leftColBox!.y.toFixed(1)}, title.y=${m1440Empty!.titleBox!.y.toFixed(1)}, rightForm.y=${m1440Empty!.rightFormBox!.y.toFixed(1)}, maskedOverlapWith4thItem=${overlap1440Empty.toFixed(1)}, bottomCss=${m1440Empty!.chainWrapBottomCss}`
            );
            expect(overlap1440Empty).toBe(0);
            await page.screenshot({ path: shotPath('quote-modal-1440-empty.png') });

            // 3) Desktop 1440x900 (2 mock files attached)
            const fileInput = dialog.locator('input#quote-popup-attachments');
            await fileInput.setInputFiles([
                { name: 'drawing-preview.png', mimeType: 'image/png', buffer: MOCK_PNG_BUFFER },
                { name: 'roller-chain-tl133.step', mimeType: 'application/octet-stream', buffer: MOCK_STEP_BUFFER },
            ]);
            await expect(dialog.getByText('2/5')).toBeVisible();
            await page.waitForTimeout(200);

            const m1440Files = await measureModalState();
            expect(m1440Files).not.toBeNull();
            expect(Math.abs(m1440Files!.leftColBox!.y - m1440Files!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(Math.abs(m1440Files!.titleBox!.y - m1440Files!.rightFormBox!.y)).toBeLessThanOrEqual(2);
            expect(m1440Files!.rightFormBox!.height).toBeGreaterThan(m1440Empty!.rightFormBox!.height);

            // Confirm bottom-left chain stays anchored to modal bottom
            const emptyBottomOffset =
                m1440Empty!.cardBox!.y +
                m1440Empty!.cardBox!.height -
                (m1440Empty!.chainWrapBox!.y + m1440Empty!.chainWrapBox!.height);
            const filesBottomOffset =
                m1440Files!.cardBox!.y +
                m1440Files!.cardBox!.height -
                (m1440Files!.chainWrapBox!.y + m1440Files!.chainWrapBox!.height);
            expect(Math.abs(emptyBottomOffset - filesBottomOffset)).toBeLessThanOrEqual(1);

            const visibleMasked1440Files = clipPolygonToBox(m1440Files!.maskedQuad, m1440Files!.cardBox!);
            const overlap1440Files = polygonArea(
                clipPolygonToBox(visibleMasked1440Files, m1440Files!.fourthItemBox!)
            );
            console.log(
                `[QuoteModal 1440x900 2-files] leftCol.y=${m1440Files!.leftColBox!.y.toFixed(1)}, rightFormHeight=${m1440Empty!.rightFormBox!.height.toFixed(1)}->${m1440Files!.rightFormBox!.height.toFixed(1)}, maskedOverlapWith4thItem=${overlap1440Files.toFixed(1)}, bottomAnchorDelta=${Math.abs(emptyBottomOffset - filesBottomOffset).toFixed(2)}`
            );
            expect(overlap1440Files).toBe(0);
            await page.screenshot({ path: shotPath('quote-modal-1440-files.png') });

            expect(errorTracker.errors).toEqual([]);
        });

        test('C2-Desktop. Home ContactSection Top Alignment, Fixed ~80px Gap & Original 3 Chains (1440x900, 0 vs 2 files)', async ({
            page,
        }) => {
            test.setTimeout(60_000);
            const errorTracker = attachErrorListeners(page);

            await page.setViewportSize({ width: 1440, height: 900 });
            await page.goto('/', { waitUntil: 'domcontentloaded' });
            await waitForPageReady(page);

            const contactSection = page.locator('#contact-section');
            await contactSection.scrollIntoViewIfNeeded();
            await page.waitForTimeout(250);
            await waitForImagesInContainer(contactSection);

            async function measureContactSection() {
                return contactSection.evaluate((el) => {
                    const grid = el.querySelector('.app-container-narrow > div.flex');
                    const leftCol = grid?.children[0] as HTMLElement | undefined;
                    const rightFormCard = grid?.children[1] as HTMLElement | undefined;
                    const topTextWrapper = leftCol?.children[0] as HTMLElement | undefined;
                    const assurancesWrapper = leftCol?.children[1] as HTMLElement | undefined;

                    const topRect = topTextWrapper?.getBoundingClientRect();
                    const assurancesRect = assurancesWrapper?.getBoundingClientRect();
                    const leftRect = leftCol?.getBoundingClientRect();
                    const rightRect = rightFormCard?.getBoundingClientRect();

                    const chainImgs = Array.from(el.querySelectorAll('img[src*="contact-chain-deco"]')).map((img) => {
                        const wrap = img.closest('div');
                        const wrapStyle = wrap ? getComputedStyle(wrap) : null;
                        return {
                            src: img.getAttribute('src') || '',
                            complete: (img as HTMLImageElement).complete,
                            naturalWidth: (img as HTMLImageElement).naturalWidth,
                            wrapDisplay: wrapStyle ? wrapStyle.display : '',
                        };
                    });

                    return {
                        verticalGap:
                            topRect && assurancesRect ? assurancesRect.y - (topRect.y + topRect.height) : -1,
                        leftColRowGapCss: leftCol ? getComputedStyle(leftCol).rowGap : '',
                        leftColTop: leftRect ? leftRect.y : -1,
                        rightFormTop: rightRect ? rightRect.y : -1,
                        rightFormHeight: rightRect ? rightRect.height : 0,
                        chainImgs,
                    };
                });
            }

            const emptyMetrics = await measureContactSection();
            expect(emptyMetrics.verticalGap).toBeGreaterThanOrEqual(76);
            expect(emptyMetrics.verticalGap).toBeLessThanOrEqual(88);
            expect(emptyMetrics.leftColRowGapCss).toBe('80px');
            expect(Math.abs(emptyMetrics.leftColTop - emptyMetrics.rightFormTop)).toBeLessThanOrEqual(2);
            expect(emptyMetrics.chainImgs.length).toBe(3);
            for (const c of emptyMetrics.chainImgs) {
                expect(c.complete).toBe(true);
                expect(c.naturalWidth).toBeGreaterThan(0);
                expect(c.wrapDisplay).not.toBe('none');
            }

            console.log(
                `[ContactSection 1440x900 empty] gap=${emptyMetrics.verticalGap.toFixed(2)}px (css=${emptyMetrics.leftColRowGapCss}), leftTop=${emptyMetrics.leftColTop.toFixed(1)}, rightTop=${emptyMetrics.rightFormTop.toFixed(1)}, formHeight=${emptyMetrics.rightFormHeight.toFixed(1)}px, chains=${emptyMetrics.chainImgs.length}`
            );
            await contactSection.screenshot({ path: shotPath('contact-section-1440-empty.png') });

            // Attach 2 mock files into #home-contact-attachments
            const homeFileInput = contactSection.locator('input#home-contact-attachments');
            await homeFileInput.setInputFiles([
                { name: 'drawing-preview.png', mimeType: 'image/png', buffer: MOCK_PNG_BUFFER },
                { name: 'roller-chain-tl133.step', mimeType: 'application/octet-stream', buffer: MOCK_STEP_BUFFER },
            ]);
            await expect(contactSection.getByText('2/5')).toBeVisible();
            await page.waitForTimeout(200);

            const filesMetrics = await measureContactSection();
            expect(filesMetrics.rightFormHeight).toBeGreaterThan(emptyMetrics.rightFormHeight);
            expect(filesMetrics.verticalGap).toBeGreaterThanOrEqual(76);
            expect(filesMetrics.verticalGap).toBeLessThanOrEqual(88);
            expect(Math.abs(filesMetrics.leftColTop - filesMetrics.rightFormTop)).toBeLessThanOrEqual(2);

            console.log(
                `[ContactSection 1440x900 2-files] gap=${filesMetrics.verticalGap.toFixed(2)}px, formHeight=${emptyMetrics.rightFormHeight.toFixed(1)}->${filesMetrics.rightFormHeight.toFixed(1)}px`
            );
            await contactSection.screenshot({ path: shotPath('contact-section-1440-files.png') });

            expect(errorTracker.errors).toEqual([]);
        });
    });

    test.describe('Mobile Suites', () => {
        test.beforeEach(async ({}, testInfo) => {
            test.skip(testInfo.project.name !== 'Mobile Chrome', 'Mobile suite runs on Mobile Chrome');
        });

        test('A-Mobile. Dark CTA Banners Smoke & Layout Regression on Mobile 390x844 & 375x812', async ({ page }) => {
            test.setTimeout(120_000);
            const errorTracker = attachErrorListeners(page);
            const { postPath, productPath } = await resolveDynamicSlugs(page);

            const routes = [
                '/tai-lieu',
                '/tai-lieu/thu-vien',
                '/tin-tuc',
                postPath,
                productPath,
                '/lien-he',
                '/en/documents',
                '/en/posts',
            ];

            for (const routePath of routes) {
                const shot390 =
                    routePath === '/tai-lieu'
                        ? 'cta-documents-mobile-390.png'
                        : routePath === '/tin-tuc'
                          ? 'cta-posts-mobile-390.png'
                          : undefined;
                await verifyCtaBannerSmokeOnRoute(
                    page,
                    routePath,
                    { width: 390, height: 844, label: '390x844' },
                    errorTracker,
                    shot390
                );
                await verifyCtaBannerSmokeOnRoute(
                    page,
                    routePath,
                    { width: 375, height: 812, label: '375x812' },
                    errorTracker
                );
            }
        });

        test('B2 & C2-Mobile. QuotePopupModal & ContactSection on Mobile 390x844', async ({ page }) => {
            test.setTimeout(60_000);
            const errorTracker = attachErrorListeners(page);

            await page.setViewportSize({ width: 390, height: 844 });
            await page.goto('/', { waitUntil: 'domcontentloaded' });
            await waitForPageReady(page);
            await assertNoHorizontalOverflow(page, '390x844 home');

            // B2: QuotePopupModal on Mobile 390x844
            await page.getByTestId('mobile-menu-toggle').click();
            const drawer = page.locator('#mobile-drawer');
            await expect(drawer).toBeVisible();
            await drawer.getByRole('button', { name: 'Nhận báo giá' }).click();

            const dialog = page.locator('[role="dialog"][aria-labelledby="quote-popup-title"]');
            await expect(dialog).toBeVisible();
            await page.waitForTimeout(250);

            const chainDisplays = await dialog
                .locator('.quote-chain-wrap')
                .evaluateAll((els) => els.map((el) => getComputedStyle(el).display));
            expect(chainDisplays.length).toBeGreaterThan(0);
            for (const d of chainDisplays) {
                expect(d).toBe('none');
            }
            await assertNoHorizontalOverflow(page, '390x844 QuotePopupModal');
            await page.screenshot({ path: shotPath('quote-modal-390-mobile.png') });

            await dialog.locator('button[aria-label="Đóng"]:visible').first().click();
            await expect(dialog).not.toBeVisible();

            // C2: ContactSection on Mobile 390x844
            const contactSection = page.locator('#contact-section');
            await contactSection.scrollIntoViewIfNeeded();
            await page.waitForTimeout(200);

            const mobileContactMetrics = await contactSection.evaluate((el) => {
                const chainImgs = Array.from(el.querySelectorAll('img[src*="contact-chain-deco"]'));
                const wrapDisplays = chainImgs.map((img) => {
                    const wrap = img.closest('div');
                    return wrap ? getComputedStyle(wrap).display : '';
                });
                const layoutGrid = el.querySelector('.app-container-narrow > div.flex');
                const leftCol = layoutGrid?.children[0] as HTMLElement | undefined;
                return {
                    totalChains: chainImgs.length,
                    wrapDisplays,
                    gridRowGap: layoutGrid ? getComputedStyle(layoutGrid).rowGap : '',
                    leftColRowGap: leftCol ? getComputedStyle(leftCol).rowGap : '',
                };
            });

            expect(mobileContactMetrics.totalChains).toBe(3);
            for (const d of mobileContactMetrics.wrapDisplays) {
                expect(d).toBe('none');
            }
            expect(mobileContactMetrics.gridRowGap).toBe('24px');
            expect(mobileContactMetrics.leftColRowGap).toBe('20px');
            await assertNoHorizontalOverflow(page, '390x844 #contact-section');
            await contactSection.screenshot({ path: shotPath('contact-section-390.png') });

            console.log(
                `[Mobile 390x844] QuoteModal chains=${chainDisplays.join(',')}; ContactSection chains=${mobileContactMetrics.wrapDisplays.join(',')}, gridGap=${mobileContactMetrics.gridRowGap}, leftGap=${mobileContactMetrics.leftColRowGap}`
            );

            expect(errorTracker.errors).toEqual([]);
        });
    });
});
