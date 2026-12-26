# Mautic 7 Commands

Mautic 7 Commands provides a web interface for running a fixed catalog of
Mautic console operations without an SSH session. It is installed by the
[Mautic 7 installer](https://github.com/IonutOjicaDE/mautic7-installer).

Open `https://your-mautic-host/commands.php` and authenticate with the
separate Commands credentials saved by the installer in
`/root/mautic-commands.txt`. Nginx provides HTTP authentication; access to the
page is restricted to the configured `commands` user.

The page offers operations such as updating segments, processing campaigns,
clearing cache and checking the database schema. Cleanup is a preview only.
Operations and their arguments are predefined; the interface does not accept
arbitrary commands or custom arguments.

`commands.php` invokes `commands.sh` as the PHP-FPM user. The runner uses the
same lock as scheduled Mautic jobs, refuses to start during backup maintenance,
and applies a 55-second timeout. Messenger workers run independently. The page
uses a session token to protect operation requests and limits displayed output.

The installer downloads both files from this repository's `main` branch and
installs them in `/usr/local/lib/mautic-installer/`. The runner expects Mautic
at `/var/www/mautic`, PHP 8.5, and the lock and backup paths configured by the
installer. Deployments therefore require the corresponding Nginx, PHP-FPM and
systemd configuration from the installer.

The original utility was inspired by
[mautic-cron-commands](https://github.com/virgilwashere/mautic-cron-commands).
