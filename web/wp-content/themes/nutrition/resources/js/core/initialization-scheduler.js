export function yieldToBrowser() {
    if (typeof globalThis.scheduler?.yield === 'function') {
        return globalThis.scheduler.yield()
    }

    return new Promise(resolve => {
        setTimeout(resolve, 0)
    })
}

export async function runInitializers(
    initializers,
    budget = 8
) {
    let started = performance.now()

    for (const initialize of initializers) {
        initialize()

        if (performance.now() - started >= budget) {
            await yieldToBrowser()
            started = performance.now()
        }
    }
}
