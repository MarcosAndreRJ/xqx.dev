# Executa comandos remotos via SSH usando as variaveis de ambiente do usuario (sem imprimir segredos).
import os, sys, winreg, paramiko

def env(name):
    v = os.environ.get(name)
    if v: return v
    for root, path in ((winreg.HKEY_CURRENT_USER, r"Environment"),
                       (winreg.HKEY_LOCAL_MACHINE, r"SYSTEM\CurrentControlSet\Control\Session Manager\Environment")):
        try:
            with winreg.OpenKey(root, path) as k:
                return winreg.QueryValueEx(k, name)[0]
        except OSError:
            pass
    return None

def connect():
    key = paramiko.RSAKey.from_private_key_file(env("SSH_KEY"), password=env("SSH_PASSPHRASE") or None)
    c = paramiko.SSHClient()
    c.load_system_host_keys(os.path.expanduser("~/.ssh/known_hosts"))
    c.set_missing_host_key_policy(paramiko.RejectPolicy())
    c.connect(env("SSH_HOST"), port=int(env("SSH_PORT") or 22), username=env("SSH_USER"), pkey=key,
              timeout=20, allow_agent=False, look_for_keys=False)
    return c

if __name__ == "__main__":
    c = connect()
    _, o, e = c.exec_command(sys.argv[1], timeout=300)
    sys.stdout.write(o.read().decode("utf-8", "replace"))
    sys.stderr.write(e.read().decode("utf-8", "replace"))
    c.close()
