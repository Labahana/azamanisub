# VTU Platform Cron Jobs

This directory contains all automated cron jobs for the VTU platform.

## Setup Instructions

### 1. Edit Cron Jobs (Update Paths)
Before setting up cron jobs, update the paths in each file to match your server:

```bash
# Replace these paths in each cron file:
/path/to/public_html/  →  Your actual public_html path
```

### 2. Add to Crontab

Run `crontab -e` and add these entries:

```bash
# Transaction Reconciler - Every 5 minutes
# Checks stuck pending transactions and updates their status
*/5 * * * * /usr/bin/php /home/username/public_html/cron/transaction_reconciler.php >> /home/username/public_html/storage/logs/cron_transactions.log 2>&1

# PIN Lock Reset - Every 5 minutes
# Unlocks accounts after PIN lockout period expires
*/5 * * * * /usr/bin/php /home/username/public_html/cron/pin_unlock.php >> /home/username/public_html/storage/logs/cron_pin_unlock.log 2>&1

# Database Backup - Daily at 2:00 AM
# Creates compressed SQL backups (keeps last 7 days)
0 2 * * * /usr/bin/php /home/username/public_html/cron/backup.php >> /home/username/public_html/storage/logs/cron_backup.log 2>&1

# Log Cleanup - Daily at 3:00 AM
# Cleans old logs from database and files
0 3 * * * /usr/bin/php /home/username/public_html/cron/cleanup_logs.php >> /home/username/public_html/storage/logs/cron_cleanup.log 2>&1

# Virtual Account Provision - Every 15 minutes
# Retries funding account creation for new users
*/15 * * * * /usr/bin/php /home/username/public_html/cron/provision_virtual_accounts.php >> /home/username/public_html/storage/logs/cron_va_provision.log 2>&1
```

### 3. Set Permissions

```bash
chmod 755 /home/username/public_html/cron/*.php
```

### 4. Verify PHP Path

Make sure `/usr/bin/php` is correct for your server. Check with:

```bash
which php
```

If different, update the cron commands accordingly.

## Cron Jobs Overview

| Job | File | Schedule | Purpose |
|-----|------|----------|---------|
| Transaction Reconciler | `transaction_reconciler.php` | Every 5 min | Handles stuck pending transactions |
| PIN Lock Reset | `pin_unlock.php` | Every 5 min | Unlocks accounts after lockout expires |
| Database Backup | `backup.php` | Daily 2:00 AM | Creates SQL backups |
| Log Cleanup | `cleanup_logs.php` | Daily 3:00 AM | Removes old logs |
| Virtual Account Provision | `provision_virtual_accounts.php` | Every 15 min | Creates funding accounts for new users |

## Log Files

All cron jobs log to `/storage/logs/`:
- `cron_transactions.log`
- `cron_pin_unlock.log`
- `cron_backup.log`
- `cron_cleanup.log`
- `cron_va_provision.log`

## Manual Testing

You can run any cron job manually for testing:

```bash
php /home/username/public_html/cron/transaction_reconciler.php
```

## Troubleshooting

1. **Permission Denied**: Check file permissions (`chmod 755`)
2. **Command Not Found**: Verify PHP path (`which php`)
3. **No Output**: Check log files in `storage/logs/`
4. **Database Errors**: Verify DB credentials in config

## Important Notes

- Keep backups in a secure location
- Monitor disk space for logs and backups
- Review transaction reconciler logic if using multiple API providers
