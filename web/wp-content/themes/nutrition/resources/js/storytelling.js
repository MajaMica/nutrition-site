import { initOrganicBackgrounds } from './core/organic-background'
import { initSectionTransitions } from './core/section-transition'
import { initNavigation } from './core/navigation'
import { initFooter } from './core/footer'
import { refreshAnimationLayout } from './core/animation-engine'
import {
    runInitializers,
    yieldToBrowser
} from './core/initialization-scheduler'
import { profileInit } from './diagnostics/frontend-profiler'

import {
    initPhilosophy,
    initManifesto,
    initServices,
    initPerformance,
    initChefNote,
    initNutritionApp,
    initNutritionAI,
    initJournal,
    initLibrary,
    initContact
} from './home'

export async function initStorytelling() {
    const initializers = [
        ['philosophy', initPhilosophy],
        ['manifesto', initManifesto],
        ['services', initServices],
        ['performance', initPerformance],
        ['chef-note', initChefNote],
        ['nutrition-app', initNutritionApp],
        ['nutrition-ai', initNutritionAI],
        ['journal', initJournal],
        ['library', initLibrary],
        ['contact', initContact],
        ['organic-backgrounds', initOrganicBackgrounds],
        ['footer', initFooter],
        ['section-transitions', initSectionTransitions]
    ]

    await runInitializers(
        initializers.map(([name, initialize]) =>
            () => profileInit(name, initialize)
        )
    )

    const resolveInitialChapter = profileInit(
        'navigation',
        initNavigation
    )

    await yieldToBrowser()

    profileInit('animation-layout:refresh', refreshAnimationLayout)

    if (resolveInitialChapter) {
        profileInit('navigation:initial-chapter', resolveInitialChapter)
    }
}
