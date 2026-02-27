# PHP Storage Manager (API + Dashboard)

## Deploy on Hostinger hPanel (Business) on subdomain: apis.glitzandglamour.com

### A) Create the subdomain
1. Log in to **Hostinger hPanel**.
2. Go to **Domains → Subdomains**.
3. Create: **apis** (so it becomes `apis.glitzandglamour.com`).
4. Ensure the subdomain's **document root** points to something like:
   - `public_html/apis` (Hostinger commonly uses this pattern)

### B) Upload the app
1. Go to **Files → File Manager**.
2. Open the subdomain folder (example: `public_html/apis/`).
3. Upload this ZIP file, then **Extract** it inside the subdomain folder.
4. Make sure you see files like:
   - `dashboard.php`, `upload.php`, `delete.php`, `files.php`, `projects.php`, `config.php`
   - folders: `storage/`, `logs/`, `includes/`

### C) Set permissions (important)
In File Manager:
- Set **storage/** and **logs/** to writable:
  - Recommended: **775**
- If uploads fail due to permissions, try **755** first, then **775**.

### D) Configure secrets (API key + dashboard password)
Edit `config.php`:
1. Set `API_KEY` to a long random key.
2. Generate a dashboard password hash:
   - On your PC (terminal):
     ```bash
     php -r "echo password_hash('YOUR_DASHBOARD_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
     ```
   - Paste that output into `DASHBOARD_PASSWORD_HASH`.

### E) Test in browser
- Dashboard:
  - `https://apis.glitzandglamour.com/dashboard.php`
- API endpoints:
  - `https://apis.glitzandglamour.com/upload.php`
  - `https://apis.glitzandglamour.com/files.php`
  - `https://apis.glitzandglamour.com/delete.php`
  - `https://apis.glitzandglamour.com/projects.php`

### F) Create first project (from dashboard or API)
In Dashboard:
- Click **+ New Project**
- Example:
  - project: `web1`
  - types: `pdfs,jpgs`

Or API:
- POST `projects.php` with `project=web1` and `types[]=pdfs&types[]=jpgs`

### G) API usage notes
All API requests require the header:
- `X-API-KEY: <your key>`

### H) Security checks
- `.htaccess` blocks:
  - `config.php`
  - `/logs/`
- `/storage/` directory listing is disabled (files remain directly accessible by URL).

### Troubleshooting
- **403/500 errors**: Ensure PHP is enabled for the subdomain and permissions for `storage/` and `logs/` are correct.
- **Uploads fail**: Check `logs/activity.log` (if writable) and Hostinger error logs.
- **DirectoryListing**: Confirm `.htaccess` is active (Apache). If Hostinger uses LiteSpeed/Apache (common), it will work.

---

## Default limits
- Max file size: 10MB (change `MAX_FILE_SIZE` in `config.php`)
- Rate limit: 20 requests/minute per IP
