"""Upload the verified release file set; no site activation or remote pruning."""
import ftplib
import hashlib
import io
import json
import os
import re
from pathlib import Path


def deploy(env=os.environ, ftp_factory=ftplib.FTP, root=Path('.')):
    keys = ('FTP_SERVER', 'FTP_USERNAME', 'FTP_PASSWORD', 'FTP_PORT', 'FTP_SERVER_DIR')
    if any(not env.get(key) for key in keys):
        raise RuntimeError('Missing FTP secret; consult the release guide.')
    version = re.search(r'^Version:\s*(\d+\.\d+\.\d+)\s*$', (root / 'ahrom-sanat/style.css').read_text(encoding='utf-8'), re.M).group(1)
    manifest = json.loads((root / f'dist/ahrom-sanat-{version}.manifest.json').read_text(encoding='utf-8'))
    # Validate every local hash before making any external write.
    for entry in manifest['files']:
        file = root / entry['path']
        resolved = file.resolve()
        theme_root = (root / 'ahrom-sanat').resolve()
        if theme_root not in resolved.parents or file.is_symlink():
            raise RuntimeError('Unsafe release file path.')
        if hashlib.sha256(file.read_bytes()).hexdigest() != entry['sha256']:
            raise RuntimeError('Release file changed after packaging.')
    ftp = ftp_factory()
    try:
        ftp.connect(env['FTP_SERVER'], int(env['FTP_PORT']), timeout=30)
        ftp.login(env['FTP_USERNAME'], env['FTP_PASSWORD'])
        ftp.cwd(env['FTP_SERVER_DIR'])
        remote_root = ftp.pwd()
        names = {Path(name.rstrip('/')).name for name in ftp.nlst()}
        if names.intersection({'wp-config.php', 'wp-admin', 'wp-content', 'wp-includes'}):
            raise RuntimeError('FTP target appears to be a WordPress root, not the theme directory.')
        if 'style.css' in names:
            header = io.BytesIO()
            ftp.retrbinary('RETR style.css', header.write)
            if b'Theme Name: Ahrom Sanat' not in header.getvalue()[:4096]:
                raise RuntimeError('FTP target contains a different theme.')
        elif {name for name in names if not name.startswith('.')}:
            raise RuntimeError('Populated FTP target has no Ahrom Sanat theme header.')
        for entry in manifest['files']:
            relative = Path(entry['path']).relative_to('ahrom-sanat')
            ftp.cwd(remote_root)
            for directory in relative.parts[:-1]:
                try:
                    ftp.cwd(directory)
                except ftplib.error_perm:
                    ftp.mkd(directory)
                    ftp.cwd(directory)
            # Keep the PHP extension on staged PHP files; never expose PHP as .tmp text.
            temporary = '.ahrom-upload-' + manifest['commit'][:12] + '-' + relative.name
            try:
                with (root / entry['path']).open('rb') as stream:
                    ftp.storbinary('STOR ' + temporary, stream)
                ftp.rename(temporary, relative.name)
            except Exception:
                try:
                    ftp.delete(temporary)  # Only this deployment's temporary file.
                except ftplib.all_errors:
                    pass
                raise
        ftp.quit()
        print(f"Uploaded {len(manifest['files'])} verified files with per-file staging/rename. No existing remote file pruned; no theme activation or database change.")
    finally:
        ftp.close()


if __name__ == '__main__':
    deploy()
