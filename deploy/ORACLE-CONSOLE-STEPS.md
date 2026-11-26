# Oracle Cloud: Click-by-Click Setup (Free Tier)

Checked against Oracle docs on 2026-11-26. Button names may change a little.

---

## 1. Sign up

1. Go to **oracle.com/cloud/free** and click **Start for free**. (check: menu names may differ)
2. Fill in country, name and email, and confirm the email. Set a password and an account name.
3. **Home Region**: pick it with care. It is **permanent**. Oracle says you can't change it later.
   - There is no region in Egypt. Close ones:
     - **Germany Central (Frankfurt)**: 3 availability domains (more chances to get a free VM)
     - **Saudi Arabia West (Jeddah)**
     - **UAE East (Dubai)**
     - **UAE Central (Abu Dhabi)**
     - **Italy Northwest (Milan)**
   - The other four have only 1 availability domain each.
   - **Always Free VMs only work in your home region.**
4. Add a mobile number and verify it.
5. Add a card. It must be a credit card or a debit card that works like a credit card. **Prepaid, virtual and single-use cards are not accepted.** Oracle puts a small **temporary hold** on the card (about $1 USD). Oracle reverses it right away, but your bank decides how long it shows.
6. Accept the terms and click **Start my free trial**. (check: menu names may differ)

> **Do NOT click "Upgrade to Pay As You Go"** (or the **Upgrade** link in the top banner). Free Tier is all you need.

> **If you see this error**: "card declined". Ask your bank to allow international online payments, or try another card.

---

## 2. Create the VM

1. Open the menu (**☰**) → **Compute** → **Instances**.
2. Click **Create instance**.
3. **Name**: for example `shaghlni-vm`. Leave the compartment as it is.
4. **Placement**: keep **AD-1** for now (look for **Always Free-eligible**).
5. **Image and shape** → click **Edit**:
   - Click **Change image** → **Canonical Ubuntu** → pick the newest LTS (for example 24.04), the **aarch64** build. (check: menu names may differ)
   - Click **Change shape** → **Virtual machine** → **Ampere** → tick **VM.Standard.A1.Flex**.
   - Set **Number of OCPUs** = **1** and **Amount of memory (GB)** = **3**. (check: menu names may differ)
   - Make sure you see the **Always Free-eligible** label. Click **Select shape**.
   - (The free Ampere limit is **2 OCPUs and 12 GB in total**, so 1 OCPU / 3 GB is well inside it.)
6. **Networking**:
   - If you have no network yet, choose **Create new virtual cloud network** and **Create new public subnet**. (check: menu names may differ)
   - **Assign a public IPv4 address**: **Yes**.
7. **Add SSH keys**: choose **Generate a key pair for me**. Click **Save private key**. You can also click **Save public key**.
   - **You can't download the key again later.** Keep the file safe.
8. **Boot volume**: leave the defaults.
9. Click **Create**. Wait until the state is **Running**, then wait 2-3 more minutes.

> **If you see this error**: "Out of capacity for shape VM.Standard.A1.Flex" or "Out of host capacity". This means there are no free Ampere machines right now.
> - Go back to **Placement** and try **AD-2** or **AD-3** (Frankfurt only. The other regions have just one).
> - Or wait a few hours and try again.

---

## 3. Open ports 80 and 443

1. Menu (**☰**) → **Networking** → **Virtual cloud networks**.
2. Click your VCN.
3. Open the **Security** tab → **Security Lists**. (Older screens: **Resources** → **Security Lists**.)
4. Click **Default Security List for ...**.
5. Open the **Security rules** tab → **Add Ingress Rules**.
6. Fill in:
   - **Source CIDR**: `0.0.0.0/0`
   - **IP Protocol**: **TCP**
   - **Destination Port Range**: `80`
7. Click **+ Another Ingress Rule** and add the same thing with port `443`.
8. Click **Add Ingress Rules**.

> Port 22 (SSH) is already open by default.

> **Note:** The Ubuntu image also has its own firewall (iptables) that only allows SSH. `setup-server.sh` opens 80/443 there too.

---

## 4. Find the IP and connect from Windows

1. **Compute** → **Instances** → click your VM.
2. In **Instance access**, copy the **Public IP address**.
3. The username for Ubuntu images is **`ubuntu`**. (Oracle Linux uses `opc`.)

**Option A: PowerShell**

Lock the key so only you can read it, then connect:

```powershell
icacls "C:\path\to\ssh-key.key" /inheritance:r
icacls "C:\path\to\ssh-key.key" /grant:r "$($env:USERNAME):(R)"
ssh -i "C:\path\to\ssh-key.key" ubuntu@YOUR_IP
```

**Option B: WSL (Ubuntu on Windows)**

```bash
cp /mnt/c/path/to/ssh-key.key ~/.ssh/oracle.key
chmod 600 ~/.ssh/oracle.key
ssh -i ~/.ssh/oracle.key ubuntu@YOUR_IP
```

> **If you see this error**:
> - "UNPROTECTED PRIVATE KEY FILE" or "bad permissions": run the `icacls` or `chmod` step again. In WSL, copy the key into `~/.ssh`. `chmod` does not work well on `/mnt/c`.
> - "Connection timed out": the VM is still booting, or the IP is wrong.
> - "Permission denied (publickey)": wrong key file, or you used `opc` instead of `ubuntu`.

---

## 5. After 1 week: check that the VM is not "idle"

Oracle may **take back** an Always Free VM if, over 7 days, **all** of these are true:
- CPU usage (95th percentile) is under 20%
- Network usage is under 20%
- Memory usage is under 20% (this one applies to Ampere A1 only)

To check:
1. **Compute** → **Instances** → click your VM.
2. Open the **Metrics** tab (older screens: **Resources** → **Metrics**). (check: menu names may differ)
3. If asked, set **Metric namespace** = `oci_computeagent`.
4. Look at **Memory Utilization** and **CPU Utilization**. Set the time range to the **last 7 days**. (check: menu names may differ)
5. You want **Memory Utilization above 20%** most of the time.

> **If the charts are empty**: the **Compute Instance Monitoring** plugin must be on. Go to the VM's **Oracle Cloud Agent** tab and turn it on. (check: menu names may differ)
