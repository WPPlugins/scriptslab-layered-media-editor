# miniPAINT (vendored)

Canvas image editing engine used by the ScriptsLab editor screen.

- Upstream: https://github.com/viliusle/miniPaint (MIT, see `LICENSE`)
- Files: `mini-paint.min.js`, `mini-paint.min.css`, `images/sprites.png`.

`mini-paint.min.js` is a prebuilt bundle. Its Help menu was trimmed to Keyboard
Shortcuts and Language, and its bundled jQuery module was replaced with a shim
(`e.exports=window.jQuery`) so it uses the jQuery shipped with WordPress (the
`jquery` script dependency). Avoid other edits to these files; if you rebuild
from upstream, set webpack `externals: { jquery: 'jQuery' }`. ScriptsLab adapts the
engine at runtime in `assets/js/admin/editor-bridge.js` (disabled tools, themes,
attachment loading and saving).

Globals the bridge relies on: `MP_GUI`, `MP_Layers`, `MP_Base_state`, `AppConfig`.
