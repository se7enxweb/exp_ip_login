<?php /* #?ini charset="utf-8"?

# The cron part "expiplogin": removes log rows older than [Log] RetentionDays, used nonces of expired links and
# old rate counters. Once an hour is plenty:
#   systemd timer (recommended): ExecStart=/usr/bin/php runcronjobs.php -q expiplogin   (OnCalendar=hourly)
#   cron:                        17 * * * * cd <installation> && php runcronjobs.php -q expiplogin
[CronjobSettings]
ExtensionDirectories[]=exp_ip_login

[CronjobPart-expiplogin]
Scripts[]
Scripts[]=expiplogin.php

*/ ?>
