# Browser UI build

This development directory uses React 18, TypeScript, Tailwind and the shadcn-style components/ui layout. The alias @ points here, so shared primitives live in components/ui and class helpers live in lib. This keeps registry imports stable without initializing a new Moodle application.

Run npm ci and npm run build here. The resulting assets/widgets.js and assets/widgets.css ship in the Moodle ZIP. The host does not run Node. Component sources and node_modules stay out of the installable archive.

21st sources are attributed in docs/SPARKS-RELEASE.md. Reused component files retain their source names. Moodle keeps its native authentication, file handling and forms.

The onboarding dialog uses Radix primitives for focus trapping, Escape dismissal and accessible labels. Theme marquee markup uses the same repeated-track pattern as the supplied React Marquee, with a native pause button and reduced-motion fallback.
