import { initOrganicBackgrounds } from './core/organic-background'
import { initSectionTransitions } from './core/section-transition'
import { initNavigation } from './core/navigation'
import { initFooter } from './core/footer'
import { profileInit } from './diagnostics/frontend-profiler'
import { refreshAnimationLayout } from './core/animation-engine'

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

export function initStorytelling() {
    profileInit('philosophy', initPhilosophy)
    profileInit('manifesto', initManifesto)
    profileInit('services', initServices)
    profileInit('performance', initPerformance)
    profileInit('chef-note', initChefNote)
    profileInit('nutrition-app', initNutritionApp)
    profileInit('nutrition-ai', initNutritionAI)
    profileInit('journal', initJournal)
    profileInit('library', initLibrary)
    profileInit('contact', initContact)
    profileInit('organic-backgrounds', initOrganicBackgrounds)
    profileInit('footer', initFooter)
    profileInit('section-transitions', initSectionTransitions)
    const resolveInitialChapter = profileInit(
        'navigation',
        initNavigation
    )

    profileInit('animation-layout:refresh', refreshAnimationLayout)

    if (resolveInitialChapter) {
        profileInit('navigation:initial-chapter', resolveInitialChapter)
    }
}
