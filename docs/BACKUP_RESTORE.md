# Backup & Restore Guide

1. **Automated Daily Backup**: Scheduled daily at `02:00` via `mandi:backup-run` (writes portable ZIP archives to `storage/app/private/backups/`).
2. **One-Click Manual Backup**: Open `/admin/settings-centre-page` -> **Backup & Restore** -> **One-Click Manual Backup**.
3. **Cloud Storage**: Configure `s3`, `gdrive`, or `ftp` disk in `config/filesystems.php` and set `backup.remote_disk` in Settings Centre.
4. **Restore on a Fresh Server**:
   ```bash
   php artisan migrate --force
   php artisan mandi:backup-restore /path/to/mandi_backup_YYYYMMDD_HHMMSS.zip
   ```
5. **Verification**: After restore, open `/admin/report-centre-page` -> **Trial Balance** and confirm `Total Debit == Total Credit`.
