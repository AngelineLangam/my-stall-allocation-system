   ## My system: TiangeLumina Fiesta Stall Allocation

**Developer:** Angeline Langam (BSIT-3B)

### The problem in my own words
During the Sta. Lumina fiesta, the market office currently assigns temporary tiangge stalls using a printed map. This manual process is flawed because vendors have to line up overnight, and some people exploit the system by using relatives to get multiple stalls. The TiangeLumina system will fix this by providing an online platform with a visible stall map that ensures fairness.

### Roles
| Role | What they can do |
| --- | --- |
| Market Office | Manages the stall slots, approves vendor applications, records payments, and views all system data. |
| Vendor | Views the stall map, applies for open slots, and views their own application status and fees. |
| Branch | Goes live at | Who controls it |
|---|---|---|
| `dev` | **Staging**: `https://SUBDOMAIN-dev.aws-deployhost.online` | You. Push anytime; it updates automatically within ~10 minutes. |
| `main` | **Production**: `https://SUBDOMAIN.aws-deployhost.online` | The PM. Changes arrive by pull request and go live when the PM releases them. |

Your SUBDOMAIN, project status and deploy history: **https://aws-deployhost.online**
Your deploy log and PHP errors: the **private log link** your instructor sends you (don't share it).

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Stall Slots | id, section, size, fee, status (open/taken) |
| Vendors | id, user_id, name, contact_info, business_name |
| Applications | id, vendor_id, stall_id, number_of_days, total_fee, status (pending/approved) |

### Key feature
The system features an interactive stall map that shows open and taken slots in real-time. It computes the total fee based on the stall size and the number of days, and it enforces a strict rule that a vendor can only have one approved stall. This must be checked in PHP (backend) because a React (frontend) check can be bypassed by a tech-savvy user; PHP ensures the database rule is absolute.

### Rules (who can do what)
- Only the Market Office can approve applications and record payments.
- Vendors can only see and apply for stalls that are currently open; they cannot see other vendors' applications.
- A vendor is strictly blocked by the system from having more than one approved stall.

## Activity #4 Postman Test Evidence
Here is my key rule test for `applications.php`:

<<<<<<< HEAD:README.md
**Success (201 Created):**
![Success Test](postman-pass-201.png)
=======
1. Clone the repo **into XAMPP's htdocs**:
   - Windows: `C:\xampp\htdocs\`
   - Mac: `/Applications/XAMPP/xamppfiles/htdocs/`
   ```bash
   git clone https://github.com/mit-adrian/YOUR-REPO.git
   cd YOUR-REPO
   git checkout dev
   ```
2. Start **Apache** and **MySQL** in XAMPP.
3. In **phpMyAdmin** (http://localhost/phpmyadmin): create a database named `it304_local`, then **Import** `database.sql`.
4. Copy `api/config.local.example.php` to `api/config.local.php`. Edit it only if your MySQL password isn't empty.
5. Check the API: open `http://localhost/YOUR-REPO/api/health.php`. You should see `"db":"ok"`.
6. Run the frontend:
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
   Open the link it shows (usually http://localhost:5173). The example Notes app should load.
>>>>>>> 060e495feeb6cec01042c660d3312ff52a1c3531:STUDENT-GUIDE.md

**Failure (409 Conflict):**
![Failure Test](postman-fail-409.png)
