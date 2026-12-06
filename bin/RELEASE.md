# DocuKnow release checklist

Before the first submission to WordPress.org:

1. `readme.txt`: set `Contributors` to your WordPress.org username(s) (a wrong name is a review warning).
2. Freemius (optional): put `id` and `public_key` in `core/freemius-config.php` and the SDK in `vendor/freemius/`. While they are empty, Freemius stays off and the plugin runs normally.
3. Assets: copy the files in `.wordpress-org/` to the SVN `assets/` folder (icon, banner). Add `screenshot-1.png`, `screenshot-2.png` and so on, then list their captions under `== Screenshots ==` in `readme.txt`.
4. Run `bash bin/lint.sh`, then the Plugin Check plugin on the plugin.
5. Build the zip from the files NOT listed in `.distignore`.
