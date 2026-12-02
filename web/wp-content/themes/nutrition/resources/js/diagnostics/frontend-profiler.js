export const profilingEnabled =
    import.meta.env.DEV &&
    new URLSearchParams(window.location.search).get('profile') === '1'

const initializers = []
const refreshes = []
const longTasks = []
const longFrames = []
const observers = []

let refreshStart = null
let initialized = false

function round(value) {
    return Number(value.toFixed(2))
}

export function profileInit(name, callback) {
    if (!profilingEnabled) return callback()

    const start = performance.now()

    try {
        return callback()
    } finally {
        initializers.push({
            name,
            start: round(start),
            duration: round(performance.now() - start)
        })
    }
}

function observe(type, callback) {
    if (!window.PerformanceObserver) return

    if (!PerformanceObserver.supportedEntryTypes?.includes(type)) {
        return
    }

    const observer = new PerformanceObserver(list => {
        list.getEntries().forEach(callback)
    })

    observer.observe({
        type,
        buffered: true
    })

    observers.push(observer)
}

export function initFrontendProfiler(ScrollTrigger) {
    if (!profilingEnabled || initialized) return

    initialized = true

    ScrollTrigger.addEventListener('refreshInit', () => {
        refreshStart = performance.now()
    })

    ScrollTrigger.addEventListener('refresh', () => {
        if (refreshStart === null) return

        refreshes.push({
            start: round(refreshStart),
            duration: round(performance.now() - refreshStart),
            triggers: ScrollTrigger.getAll().length
        })

        refreshStart = null
    })

    observe('longtask', entry => {
        longTasks.push({
            start: round(entry.startTime),
            duration: round(entry.duration),
            blocking: round(Math.max(0, entry.duration - 50))
        })
    })

    observe('long-animation-frame', entry => {
        longFrames.push({
            start: round(entry.startTime),
            duration: round(entry.duration),
            blocking: round(entry.blockingDuration),
            scripts: Array.from(entry.scripts ?? [], script => ({
                source: script.sourceURL,
                function: script.sourceFunctionName,
                duration: round(script.duration),
                forcedLayout: round(
                    script.forcedStyleAndLayoutDuration ?? 0
                )
            }))
        })
    })

    window.frontendProfiler = {
        report() {
            console.group('Frontend Performance Diagnostics')

            console.log('Initializers')
            console.table(initializers)

            console.log('ScrollTrigger refreshes')
            console.table(refreshes)

            console.log('Long tasks')
            console.table(longTasks)

            console.log('Long animation frames')
            console.table(longFrames.map(({ scripts, ...frame }) => frame))

            console.log('Script attribution')
            console.table(longFrames.flatMap(frame =>
                frame.scripts.map(script => ({
                    frameStart: frame.start,
                    ...script
                }))
            ))

            console.log('Performance marks')
            console.table(
                performance.getEntriesByType('mark').map(entry => ({
                    name: entry.name,
                    start: round(entry.startTime)
                }))
            )

            console.log('Observed blocking time:', round(
                longTasks.reduce((sum, task) => sum + task.blocking, 0)
            ), 'ms')

            console.log('Active ScrollTriggers:', ScrollTrigger.getAll().length)

            console.groupEnd()
        },

        data() {
            return {
                initializers,
                refreshes,
                longTasks,
                longFrames
            }
        }
    }
}

export async function profileAsyncInit(name, callback) {
    if (!profilingEnabled) return callback()

    const start = performance.now()

    try {
        return await callback()
    } finally {
        initializers.push({
            name,
            start: round(start),
            duration: round(performance.now() - start)
        })
    }
}
