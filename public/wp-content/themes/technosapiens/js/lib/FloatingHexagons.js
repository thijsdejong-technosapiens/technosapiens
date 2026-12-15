/**
 * class FloatingHexagons
 * Injects 1–3 fixed decorative hexagons in the viewport side gutters.
 * Idle spin via CSS; scroll adds subtle parallax translate and extra rotation.
 * Hidden below lg and when prefers-reduced-motion is set (caller also guards).
 */
class FloatingHexagons {

    ROOT_CLASS = 'floating-hexagons'
    HEX_CLASS = 'floating-hexagon'
    HEX_GLITCHING_CLASS = 'floating-hexagon--glitching'
    MOUSE_CLASS = 'floating-hexagon__mouse'
    SPIN_CLASS = 'floating-hexagon__spin'
    SHAPE_CLASS = 'floating-hexagon__shape'
    GLITCH_CLASS = 'floating-hexagon__glitch'
    DESKTOP_MQ = '(min-width: 1025px)'
    MIN_COUNT = 1
    MAX_COUNT = 3
    MIN_SIZE = 160
    MAX_SIZE = 480
    // Pointy-top regular hex: width / height = √3 / 2
    HEX_WIDTH_RATIO = Math.sqrt(3) / 2
    MIN_GUTTER = 80
    TRAVEL_MIN = 140
    TRAVEL_MAX = 520
    ROTATE_TOTAL_MIN = 90
    ROTATE_TOTAL_MAX = 280
    // Top portion of the viewport that counts as "above the fold"
    ABOVE_FOLD_RATIO = 0.4
    IDLE_DURATION_MIN = 18
    IDLE_DURATION_MAX = 60
    GLITCH_INTERVAL_MS = 9000
    GLITCH_DURATION_MS = 220
    RESIZE_DEBOUNCE_MS = 180
    // Subtle horizontal follow: realtime while moving, soft settle when idle
    MOUSE_FOLLOW_X = 10
    MOUSE_LERP_ACTIVE_MIN = 0.28
    MOUSE_LERP_ACTIVE_MAX = 0.48
    MOUSE_LERP_SETTLE_MIN = 0.045
    MOUSE_LERP_SETTLE_MAX = 0.09
    POINTER_IDLE_MS = 120
    MOUSE_SETTLE_EPSILON = 0.05
    COLORS = ['primary', 'secondary']

    /**
     * FloatingHexagons constructor
     */
    constructor() {
        this.state = {
            $root: null,
            hexes: [],
            desktopMq: window.matchMedia(this.DESKTOP_MQ),
            resizeTimer: null,
            pointerIdleTimer: null,
            ticking: false,
            mouseLoopActive: false,
            scrollY: window.scrollY || 0,
            maxScroll: 1,
            pointerNormX: 0,
            pointerActive: false,
        }

        this.onScroll = this.onScroll.bind(this)
        this.onPointerMove = this.onPointerMove.bind(this)
        this.onPointerLeave = this.onPointerLeave.bind(this)
        this.onResize = this.onResize.bind(this)
        this.onDesktopChange = this.onDesktopChange.bind(this)
        this.flushPaint = this.flushPaint.bind(this)
        this.tickMouse = this.tickMouse.bind(this)

        this.init()
    }

    /**
     * Create root, bind listeners, first spawn
     */
    init() {
        this.state.$root = document.createElement('div')
        this.state.$root.className = this.ROOT_CLASS
        this.state.$root.setAttribute('aria-hidden', 'true')
        document.body.appendChild(this.state.$root)

        window.addEventListener('scroll', this.onScroll, {passive: true})
        window.addEventListener('pointermove', this.onPointerMove, {passive: true})
        document.documentElement.addEventListener('pointerleave', this.onPointerLeave)
        window.addEventListener('resize', this.onResize, {passive: true})

        if (this.state.desktopMq.addEventListener) {
            this.state.desktopMq.addEventListener('change', this.onDesktopChange)
        } else {
            this.state.desktopMq.addListener(this.onDesktopChange)
        }

        this.rebuild()
    }

    /**
     * @param {MediaQueryListEvent} event
     */
    onDesktopChange(event) {
        if (!event.matches) {
            this.clearHexes()
            return
        }

        this.rebuild()
    }

    /**
     * Debounced rebuild on resize
     */
    onResize() {
        window.clearTimeout(this.state.resizeTimer)
        this.state.resizeTimer = window.setTimeout(() => {
            this.rebuild()
        }, this.RESIZE_DEBOUNCE_MS)
    }

    /**
     * Queue a parallax paint on the next frame
     */
    onScroll() {
        this.state.scrollY = window.scrollY || 0
        this.queuePaint()
    }

    /**
     * Track pointer X as normalized -1…1 from viewport center
     * @param {PointerEvent} event
     */
    onPointerMove(event) {
        const width = window.innerWidth || 1
        this.state.pointerNormX = this.clamp((event.clientX / width) * 2 - 1, -1, 1)
        this.state.pointerActive = true
        window.clearTimeout(this.state.pointerIdleTimer)
        this.state.pointerIdleTimer = window.setTimeout(() => {
            this.state.pointerActive = false
            this.startMouseLoop()
        }, this.POINTER_IDLE_MS)
        this.startMouseLoop()
    }

    /**
     * Ease hexes back when the pointer leaves the document
     */
    onPointerLeave() {
        this.state.pointerNormX = 0
        this.state.pointerActive = false
        window.clearTimeout(this.state.pointerIdleTimer)
        this.startMouseLoop()
    }

    /**
     * Coalesce scroll updates into one rAF paint
     */
    queuePaint() {
        if (this.state.ticking || this.state.hexes.length === 0) return

        this.state.ticking = true
        window.requestAnimationFrame(this.flushPaint)
    }

    /**
     * Apply scroll transforms (mouse is handled by its own settle loop)
     */
    flushPaint() {
        this.state.ticking = false
        this.updateMaxScroll()
        this.state.hexes.forEach((hex) => this.applyScrollTransform(hex))
    }

    /**
     * Keep a rAF loop running while hexes chase / settle toward the pointer
     */
    startMouseLoop() {
        if (this.state.mouseLoopActive || this.state.hexes.length === 0) return

        this.state.mouseLoopActive = true
        window.requestAnimationFrame(this.tickMouse)
    }

    /**
     * Realtime chase while moving; softer ease-out when the pointer idles
     */
    tickMouse() {
        if (this.state.hexes.length === 0) {
            this.state.mouseLoopActive = false
            return
        }

        let stillMoving = false

        this.state.hexes.forEach((hex) => {
            const targetX = this.state.pointerNormX * this.MOUSE_FOLLOW_X * hex.mouseFactor
            const lerp = this.state.pointerActive ? hex.mouseLerpActive : hex.mouseLerpSettle
            hex.mouseX += (targetX - hex.mouseX) * lerp

            if (Math.abs(targetX - hex.mouseX) > this.MOUSE_SETTLE_EPSILON) {
                stillMoving = true
            } else {
                hex.mouseX = targetX
            }

            this.applyMouseTransform(hex)
            this.applyScrollTransform(hex)
        })

        if (stillMoving || this.state.pointerActive) {
            window.requestAnimationFrame(this.tickMouse)
            return
        }

        this.state.mouseLoopActive = false
    }

    /**
     * Cache scrollable document distance so parallax spans the full page
     */
    updateMaxScroll() {
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight
        const documentHeight = Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight
        )
        this.state.maxScroll = Math.max(1, documentHeight - viewportHeight)
    }

    /**
     * @returns {number} 0–1 scroll progress through the page
     */
    getScrollProgress() {
        return this.clamp(this.state.scrollY / this.state.maxScroll, 0, 1)
    }

    /**
     * Clear and respawn when gutters allow
     */
    rebuild() {
        this.clearHexes()

        if (!this.state.desktopMq.matches) return

        this.updateMaxScroll()

        const gutters = this.getGutterMetrics()
        const sides = []

        if (gutters.left >= this.MIN_GUTTER) sides.push('left')
        if (gutters.right >= this.MIN_GUTTER) sides.push('right')
        if (sides.length === 0) return

        const count = this.randomInt(this.MIN_COUNT, this.MAX_COUNT)
        const assignedSides = this.pickSides(count, sides)

        // First hex is always anchored above the fold
        assignedSides.forEach((side, index) => {
            this.state.hexes.push(this.createHex(side, gutters, {aboveFold: index === 0}))
        })

        this.assignIndependentSpeeds()
        this.assignColors()

        this.state.hexes.forEach((hex) => {
            this.state.$root.appendChild(hex.$el)
            this.applyScrollTransform(hex)
            this.applyMouseTransform(hex)
            this.scheduleGlitch(hex)
        })
    }

    /**
     * Remove all hex DOM nodes, timers, and state
     */
    clearHexes() {
        this.state.hexes.forEach((hex) => this.clearGlitchTimers(hex))
        this.state.hexes = []
        this.state.mouseLoopActive = false
        window.clearTimeout(this.state.pointerIdleTimer)
        if (this.state.$root) this.state.$root.replaceChildren()
    }

    /**
     * Content column vs viewport → usable side gutters
     * @returns {{left: number, right: number, leftEdge: number, rightEdge: number, viewportWidth: number, viewportHeight: number}}
     */
    getGutterMetrics() {
        const styles = getComputedStyle(document.documentElement)
        const baseWidth = this.parseCssPx(styles.getPropertyValue('--ts-base-width')) || 1410
        const space8 = this.parseCssPx(styles.getPropertyValue('--ts-space-8')) || 32
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight
        const containerOuter = Math.min(viewportWidth, baseWidth + space8)
        const leftEdge = (viewportWidth - containerOuter) / 2
        const rightEdge = leftEdge + containerOuter

        return {
            left: leftEdge,
            right: viewportWidth - rightEdge,
            leftEdge,
            rightEdge,
            viewportWidth,
            viewportHeight,
        }
    }

    /**
     * @param {number} count
     * @param {string[]} availableSides
     * @returns {string[]}
     */
    pickSides(count, availableSides) {
        if (availableSides.length === 1) {
            return Array.from({length: count}, () => availableSides[0])
        }

        if (count === 1) {
            return [availableSides[this.randomInt(0, 1)]]
        }

        const sides = ['left', 'right']
        while (sides.length < count) {
            sides.push(availableSides[this.randomInt(0, availableSides.length - 1)])
        }

        return sides
    }

    /**
     * @param {'left'|'right'} side
     * @param {{left: number, right: number, leftEdge: number, rightEdge: number, viewportWidth: number, viewportHeight: number}} gutters
     * @param {{aboveFold?: boolean}} [options]
     * @returns {{$el: HTMLElement, $shape: HTMLElement, side: string, width: number, height: number, baseX: number, baseY: number, travelY: number, rotateAmount: number, color: string|null}}
     */
    createHex(side, gutters, options = {}) {
        const height = this.randomInt(this.MIN_SIZE, this.MAX_SIZE)
        const width = height * this.HEX_WIDTH_RATIO

        // Flush against the content column, then randomly push further off-screen
        let baseX
        if (side === 'left') {
            const flushX = gutters.leftEdge - width
            baseX = this.randomFloat(flushX - width * 0.5, flushX)
        } else {
            const flushX = gutters.rightEdge
            baseX = this.randomFloat(flushX, flushX + width * 0.5)
        }

        const minY = gutters.viewportHeight * 0.06
        const foldMaxY = gutters.viewportHeight * this.ABOVE_FOLD_RATIO - height * 0.15
        const pageMaxY = Math.max(minY, gutters.viewportHeight - height * 0.35)
        let baseY

        if (options.aboveFold) {
            const maxY = Math.max(minY, Math.min(foldMaxY, pageMaxY))
            baseY = this.randomFloat(minY, maxY)
        } else {
            baseY = this.randomFloat(minY, pageMaxY)
        }

        const idleDirection = Math.random() > 0.5 ? 'normal' : 'reverse'

        const $el = document.createElement('div')
        $el.className = this.HEX_CLASS
        $el.style.width = `${width}px`
        $el.style.height = `${height}px`

        const $mouse = document.createElement('div')
        $mouse.className = this.MOUSE_CLASS

        const $spin = document.createElement('div')
        $spin.className = this.SPIN_CLASS
        $spin.style.setProperty('--floating-hexagon-idle-direction', idleDirection)

        const $shape = document.createElement('div')
        $shape.className = this.SHAPE_CLASS

        const $glitchA = document.createElement('div')
        $glitchA.className = `${this.GLITCH_CLASS} ${this.GLITCH_CLASS}--a`

        const $glitchB = document.createElement('div')
        $glitchB.className = `${this.GLITCH_CLASS} ${this.GLITCH_CLASS}--b`

        $spin.appendChild($shape)
        $spin.appendChild($glitchA)
        $spin.appendChild($glitchB)
        $mouse.appendChild($spin)
        $el.appendChild($mouse)

        return {
            $el,
            $mouse,
            $spin,
            $shape,
            $glitchA,
            $glitchB,
            side,
            width,
            height,
            baseX,
            baseY,
            travelY: 0,
            rotateAmount: 0,
            mouseFactor: this.randomFloat(0.65, 1),
            mouseLerpActive: this.MOUSE_LERP_ACTIVE_MIN,
            mouseLerpSettle: this.MOUSE_LERP_SETTLE_MIN,
            mouseX: 0,
            color: null,
            glitchStartTimer: null,
            glitchInterval: null,
            glitchEndTimer: null,
        }
    }

    /**
     * Stagger first glitch per hex, then repeat every 9s independently
     * @param {{$el: HTMLElement, glitchStartTimer: number|null, glitchInterval: number|null, glitchEndTimer: number|null}} hex
     */
    scheduleGlitch(hex) {
        const initialDelay = this.randomFloat(0, this.GLITCH_INTERVAL_MS)

        hex.glitchStartTimer = window.setTimeout(() => {
            this.fireGlitch(hex)
            hex.glitchInterval = window.setInterval(() => {
                this.fireGlitch(hex)
            }, this.GLITCH_INTERVAL_MS)
        }, initialDelay)
    }

    /**
     * @param {{$el: HTMLElement, glitchEndTimer: number|null}} hex
     */
    fireGlitch(hex) {
        hex.$el.classList.add(this.HEX_GLITCHING_CLASS)
        window.clearTimeout(hex.glitchEndTimer)
        hex.glitchEndTimer = window.setTimeout(() => {
            hex.$el.classList.remove(this.HEX_GLITCHING_CLASS)
        }, this.GLITCH_DURATION_MS)
    }

    /**
     * @param {{glitchStartTimer: number|null, glitchInterval: number|null, glitchEndTimer: number|null, $el: HTMLElement}} hex
     */
    clearGlitchTimers(hex) {
        window.clearTimeout(hex.glitchStartTimer)
        window.clearInterval(hex.glitchInterval)
        window.clearTimeout(hex.glitchEndTimer)
        hex.$el.classList.remove(this.HEX_GLITCHING_CLASS)
    }

    /**
     * Give each hex clearly different scroll travel, scroll-rotate, idle spin, and mouse chase rates
     */
    assignIndependentSpeeds() {
        const count = this.state.hexes.length
        const travelMagnitudes = this.spreadMagnitudes(count, this.TRAVEL_MIN, this.TRAVEL_MAX)
        const rotateMagnitudes = this.spreadMagnitudes(count, this.ROTATE_TOTAL_MIN, this.ROTATE_TOTAL_MAX)
        const idleDurations = this.spreadMagnitudes(count, this.IDLE_DURATION_MIN, this.IDLE_DURATION_MAX)
        const mouseLerpActive = this.spreadMagnitudes(count, this.MOUSE_LERP_ACTIVE_MIN, this.MOUSE_LERP_ACTIVE_MAX)
        const mouseLerpSettle = this.spreadMagnitudes(count, this.MOUSE_LERP_SETTLE_MIN, this.MOUSE_LERP_SETTLE_MAX)

        this.state.hexes.forEach((hex, index) => {
            hex.travelY = travelMagnitudes[index] * (Math.random() > 0.5 ? 1 : -1)
            hex.rotateAmount = rotateMagnitudes[index] * (Math.random() > 0.5 ? 1 : -1)
            hex.mouseLerpActive = mouseLerpActive[index]
            hex.mouseLerpSettle = mouseLerpSettle[index]
            hex.$spin.style.setProperty('--floating-hexagon-idle-duration', `${idleDurations[index]}s`)
        })
    }

    /**
     * Evenly spaced magnitudes (shuffled) so speeds stay visibly independent
     * @param {number} count
     * @param {number} min
     * @param {number} max
     * @returns {number[]}
     */
    spreadMagnitudes(count, min, max) {
        if (count <= 0) return []

        const values = []
        if (count === 1) {
            values.push(this.randomFloat(min, max))
        } else {
            for (let index = 0; index < count; index++) {
                const t = index / (count - 1)
                values.push(min + t * (max - min))
            }
            this.shuffle(values)
        }

        return values
    }

    /**
     * @param {Array} items
     */
    shuffle(items) {
        for (let index = items.length - 1; index > 0; index--) {
            const swapIndex = this.randomInt(0, index)
            const current = items[index]
            items[index] = items[swapIndex]
            items[swapIndex] = current
        }
    }

    /**
     * Assign primary/secondary fills. Two hexes always get opposite colors;
     * otherwise overlapping hexes alternate, and the rest stay random.
     */
    assignColors() {
        if (this.state.hexes.length === 2) {
            const firstColor = this.COLORS[this.randomInt(0, this.COLORS.length - 1)]
            const secondColor = firstColor === 'primary' ? 'secondary' : 'primary'
            this.applyColor(this.state.hexes[0], firstColor)
            this.applyColor(this.state.hexes[1], secondColor)
            return
        }

        this.state.hexes.forEach((hex, index) => {
            const overlapping = this.state.hexes
                .slice(0, index)
                .filter((other) => this.hexesOverlap(hex, other))

            if (overlapping.length === 0) {
                this.applyColor(hex, this.COLORS[this.randomInt(0, this.COLORS.length - 1)])
                return
            }

            const primaryCount = overlapping.filter((other) => other.color === 'primary').length
            const secondaryCount = overlapping.filter((other) => other.color === 'secondary').length

            if (primaryCount > secondaryCount) {
                this.applyColor(hex, 'secondary')
            } else if (secondaryCount > primaryCount) {
                this.applyColor(hex, 'primary')
            } else {
                this.applyColor(hex, overlapping[0].color === 'primary' ? 'secondary' : 'primary')
            }
        })
    }

    /**
     * @param {{$shape: HTMLElement, $glitchA: HTMLElement, $glitchB: HTMLElement, color: string|null}} hex
     * @param {'primary'|'secondary'} color
     */
    applyColor(hex, color) {
        hex.color = color
        const oppositeColor = color === 'primary' ? 'secondary' : 'primary'

        hex.$shape.className = `${this.SHAPE_CLASS} ${this.SHAPE_CLASS}--${color}`
        // Chromatic split: clone A matches base, clone B uses the opposite brand color
        hex.$glitchA.className = `${this.GLITCH_CLASS} ${this.GLITCH_CLASS}--a ${this.GLITCH_CLASS}--${color}`
        hex.$glitchB.className = `${this.GLITCH_CLASS} ${this.GLITCH_CLASS}--b ${this.GLITCH_CLASS}--${oppositeColor}`
    }

    /**
     * Axis-aligned bounds overlap at rest position
     * @param {{baseX: number, baseY: number, width: number, height: number}} a
     * @param {{baseX: number, baseY: number, width: number, height: number}} b
     * @returns {boolean}
     */
    hexesOverlap(a, b) {
        return !(
            a.baseX + a.width <= b.baseX
            || b.baseX + b.width <= a.baseX
            || a.baseY + a.height <= b.baseY
            || b.baseY + b.height <= a.baseY
        )
    }

    /**
     * @param {{$el: HTMLElement, baseX: number, baseY: number, travelY: number, rotateAmount: number}} hex
     */
    applyScrollTransform(hex) {
        const progress = this.getScrollProgress()
        const dy = hex.travelY * progress
        const rotate = hex.rotateAmount * progress

        hex.$el.style.transform = `translate3d(${hex.baseX}px, ${hex.baseY + dy}px, 0) rotate(${rotate}deg)`
    }

    /**
     * @param {{$mouse: HTMLElement, mouseX: number}} hex
     */
    applyMouseTransform(hex) {
        hex.$mouse.style.transform = `translate3d(${hex.mouseX}px, 0, 0)`
    }

    /**
     * @param {string} value
     * @returns {number|null}
     */
    parseCssPx(value) {
        const parsed = parseFloat(String(value).trim())
        return Number.isFinite(parsed) ? parsed : null
    }

    /**
     * @param {number} min
     * @param {number} max
     * @returns {number}
     */
    randomInt(min, max) {
        return Math.floor(Math.random() * (max - min + 1)) + min
    }

    /**
     * @param {number} min
     * @param {number} max
     * @returns {number}
     */
    randomFloat(min, max) {
        return Math.random() * (max - min) + min
    }

    /**
     * @param {number} value
     * @param {number} min
     * @param {number} max
     * @returns {number}
     */
    clamp(value, min, max) {
        return Math.min(max, Math.max(min, value))
    }
}

export default FloatingHexagons
