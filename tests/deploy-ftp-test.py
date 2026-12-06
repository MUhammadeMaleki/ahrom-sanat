"""Read/write operations are mocked; this test never contacts a server."""
import ftplib
import importlib.util
import unittest
from pathlib import Path
from unittest.mock import MagicMock

spec = importlib.util.spec_from_file_location('deploy_ftp', Path(__file__).parent.parent / 'scripts/deploy-ftp.py')
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
ENV = {key: value for key, value in zip(('FTP_SERVER', 'FTP_USERNAME', 'FTP_PASSWORD', 'FTP_PORT', 'FTP_SERVER_DIR'), ('example.invalid', 'test-user', 'test-only', '21', '/'))}


class DeploymentTests(unittest.TestCase):
    def ftp(self, names=('style.css', 'assets')):
        ftp = MagicMock()
        ftp.nlst.return_value = names
        ftp.pwd.return_value = '/'
        ftp.retrbinary.side_effect = lambda command, callback: callback(b'Theme Name: Ahrom Sanat\n')
        return ftp

    def test_scoped_chroot_and_atomic_file_replacement(self):
        ftp = self.ftp()
        module.deploy(ENV, lambda: ftp)
        self.assertGreater(ftp.storbinary.call_count, 30)
        self.assertEqual(ftp.storbinary.call_count, ftp.rename.call_count)
        ftp.delete.assert_not_called()
        for call in ftp.storbinary.call_args_list:
            self.assertTrue(call.args[0].startswith('STOR .ahrom-upload-'))

    def test_wordpress_root_is_rejected_without_writes(self):
        ftp = self.ftp(('wp-content', 'wp-config.php'))
        with self.assertRaises(RuntimeError): module.deploy(ENV, lambda: ftp)
        ftp.storbinary.assert_not_called()

    def test_other_theme_is_rejected_without_writes(self):
        ftp = self.ftp()
        ftp.retrbinary.side_effect = lambda command, callback: callback(b'Theme Name: Another Theme')
        with self.assertRaises(RuntimeError): module.deploy(ENV, lambda: ftp)
        ftp.storbinary.assert_not_called()

    def test_rename_failure_preserves_existing_destination(self):
        ftp = self.ftp()
        ftp.rename.side_effect = ftplib.error_perm('550 simulated rename failure')
        with self.assertRaises(ftplib.error_perm): module.deploy(ENV, lambda: ftp)
        self.assertEqual(ftp.delete.call_count, 1)
        self.assertTrue(ftp.delete.call_args.args[0].startswith('.ahrom-upload-'))
        self.assertNotEqual(ftp.delete.call_args.args[0], ftp.rename.call_args.args[1])

    def test_missing_secret_has_no_network_or_write(self):
        factory = MagicMock()
        with self.assertRaises(RuntimeError): module.deploy({}, factory)
        factory.assert_not_called()


if __name__ == '__main__': unittest.main()
