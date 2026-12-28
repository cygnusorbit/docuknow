# DocuKnow release checklist

Before the first submission to WordPress.org:

1. `readme.txt`: set `Contributors` to your WordPress.org username(s) (a wrong name is a review warning).
2. Pro promo: it is switched off in `core/promo.json` while WordPress.org reviews the plugin. After approval, run `python3 .patch-backups/P358-promo-switch.py on` to turn it back on. (Freemius was removed; nothing to set up.)
3. Assets: copy the files in `.wordpress-org/` to the SVN `assets/` folder (icon, banner). Add `screenshot-1.png`, `screenshot-2.png` and so on, then list their captions under `== Screenshots ==` in `readme.txt`.
4. Run `bash bin/lint.sh`, then the Plugin Check plugin on the plugin.
5. Build the zip from the files NOT listed in `.distignore`.
