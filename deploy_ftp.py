import ftplib
import getpass
import os
import sys

FTP_HOST = "ftpupload.net"
FTP_USER = "if0_43591802"
REMOTE_ROOT = "/debug.id.vn/htdocs"
LOCAL_ROOT = os.path.dirname(os.path.abspath(__file__))

DEPLOY_FILES = [
    "index.php",
    ".htaccess",
    "robots.txt",
    "llms.txt",
]

DEPLOY_DIRS = [
    "app",
    "config",
    "public",
    "views",
]

def load_password():
    env_file = os.path.join(LOCAL_ROOT, ".env.deploy")
    if os.path.isfile(env_file):
        with open(env_file, "r", encoding="utf-8") as f:
            for line in f:
                line = line.strip()
                if line.startswith("FTP_PASSWORD="):
                    val = line.split("=", 1)[1].strip().strip("\"'")
                    if val:
                        return val
    env_pass = os.environ.get("FTP_PASSWORD", "").strip()
    if env_pass:
        return env_pass
    return getpass.getpass(f"Nhap FTP Password cho {FTP_USER}@{FTP_HOST}: ").strip()

def ensure_remote_dir(ftp, path, created_cache):
    if path in created_cache:
        return
    parts = [p for p in path.split("/") if p]
    cur = ""
    for part in parts:
        cur += "/" + part
        if cur in created_cache:
            continue
        try:
            ftp.cwd(cur)
        except ftplib.error_perm:
            try:
                ftp.mkd(cur)
            except ftplib.error_perm:
                pass
        created_cache.add(cur)

def upload_file(ftp, local_path, remote_path, created_cache):
    remote_dir = os.path.dirname(remote_path).replace("\\", "/")
    ensure_remote_dir(ftp, remote_dir, created_cache)
    ftp.cwd(remote_dir)
    filename = os.path.basename(remote_path)
    with open(local_path, "rb") as f:
        ftp.storbinary(f"STOR {filename}", f)
    print(f"  [OK] {remote_path}", flush=True)

def main():
    password = load_password()
    if not password:
        print("Thieu FTP Password.", flush=True)
        sys.exit(1)

    only_targets = set(sys.argv[1:])

    print(f"Dang ket noi {FTP_USER}@{FTP_HOST} -> {REMOTE_ROOT} ...", flush=True)
    ftp = ftplib.FTP(timeout=15)
    ftp.connect(FTP_HOST, 21)
    ftp.login(FTP_USER, password)
    ftp.set_pasv(True)
    print("Dang nhap FTP thanh cong!", flush=True)

    created_cache = set()
    count = 0

    all_rel = []
    for rel in DEPLOY_FILES:
        if os.path.isfile(os.path.join(LOCAL_ROOT, rel)):
            all_rel.append(rel)

    for dname in DEPLOY_DIRS:
        base = os.path.join(LOCAL_ROOT, dname)
        for root, _, files in os.walk(base):
            for fname in files:
                lp = os.path.join(root, fname)
                rel = os.path.relpath(lp, LOCAL_ROOT).replace("\\", "/")
                if rel.startswith("public/uploads/originals/") and fname != ".gitkeep":
                    continue
                if rel.startswith("public/uploads/processed/") and fname != ".gitkeep":
                    continue
                all_rel.append(rel)

    for rel in all_rel:
        if only_targets and rel not in only_targets:
            continue
        lp = os.path.join(LOCAL_ROOT, rel)
        upload_file(ftp, lp, f"{REMOTE_ROOT}/{rel}", created_cache)
        count += 1

    ftp.quit()
    print(f"\nHOAN TAT! Da day {count} file len https://debug.id.vn/", flush=True)

if __name__ == "__main__":
    main()
