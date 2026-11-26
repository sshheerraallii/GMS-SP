# Building the V9 stylesheet

`public/css/v2.css` is a build artifact that is **committed to the repo**, because the production
server has no node. Rebuild it whenever `resources/css/v2.css` or any `resources/views-v2/` file
changes (Tailwind scans the views for class names):

```
npm ci
npx vite build --config vite.v2.config.js
```

Output: `public/css/v2.css`. Commit it with the change.

`vite.config.js` and `public/build/` are the **classic** look's assets. Do not rebuild them.
They have been frozen since before V5 and the Phase 10 design system is tuned against that exact
output — rebuilding with a newer Tailwind changes it. If they ever do need rebuilding, treat it as
its own release with its own rollback, not as part of a feature.
