# Interactive chronicle revision — 2 December 2026

Scope: WEB-01, WEB-02 (email draft only), WEB-04. Public platform landing only; no database migrations, tenant routes, authorization or infrastructure redesign.

Implements seven illustrated chapters with source backs, keyboard-operated flips, contextual term drawers, reading rail, local fonts, GSAP reduced-motion branches, Lucide icons, three service previews, reference filters and a native dialog story composer. Contributions remain voluntary. Form input stays in memory and creates an email draft; it does not claim successful delivery or publish stories.

Nine original illustrations were generated with the built-in image tool using an illuminated storybook style, midnight indigo, parchment, antique gold, emerald and terracotta. Subjects: sanctuary terrace; aniconic parchment and lamp; aniconic study hall; courtyard library; maritime harbor; coastal mosque; Priangan kobong; contemporary study hall; writing desk. No human figures were requested. All are stored under `apps/platform-v2/public/assets/chronicle/` in AVIF and WebP.

Validation: Vite build and JavaScript syntax check passed. Chrome headless found no horizontal overflow at 320, 390, 768, 1440 and 1920 px, seven cards, no uncaught JS errors or broken images. Card flip, email draft and Escape close were exercised. A scroll observer overriding a clicked service tab was found and corrected. Local Laravel test was blocked by existing PostgreSQL test authentication; GitHub v2 quality remains required before deployment.

Limitations: service panels are labeled simulations. No production story storage or sending endpoint is introduced. Real iPhone/Android and screen-reader testing, measured field Core Web Vitals and a formal WCAG audit are not claimed. Motion uses native scrolling and sticky chapter cards rather than scroll capture.
