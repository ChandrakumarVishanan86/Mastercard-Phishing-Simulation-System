Mastercard Phishing Simulation System
A cybersecurity job simulation (Forage style) that shows how a phishing attack works.
The app sends a fake email, records who opens it, clicks the link and types a password,
then teaches the employee what went wrong.
Built with PHP, MySQLi, HTML, CSS, JavaScript, Bootstrap 5 and Chart.js.
No Python, Node, React or npm. It runs on WAMP out of the box.
> Education only. The app sends no real email and stores no real password.
> Use it on a test PC with people who agreed to take part.
---
What I built
Area	Details
Login and session	Admin login with a hashed (bcrypt) password, PHP sessions, every page redirects to login if you are not signed in
Dashboard	Live numbers from SQL `COUNT` queries, 4 stat cards, Chart.js bar chart (phishing rate per team), doughnut chart (clicked / reported / ignored)
Employees	Full CRUD: add, edit, delete, search, and 5 status states (Not Sent, Sent, Opened, Clicked, Phished, Reported)
Campaigns	Create a campaign, pick recipients, launch it, see the tracking table
Phishing flow	Fake email preview, "Verify Account" link, fake login page, captured action saved to the database, then a "You got phished" training page with the 3-second rule
Results	Per-team success rate with SQL `GROUP BY`, campaign filter, password column masked behind an eye toggle
Files
```
phishing-system/
  database.sql        schema + sample data (10 employees, 4 teams, 2 campaigns)
  db_connect.php      MySQLi connection + helper functions
  index.php           redirect to login or dashboard
  login.php           admin login
  logout.php          destroy the session
  dashboard.php       live stats + two Chart.js charts
  employees.php       employee list + CRUD + search
  campaigns.php       campaign list + create form
  send_campaign.php   choose recipients, launch, fake email preview
  simulate.php        fake login page (the simulated attack)
  phished.php         training page shown after the simulation
  results.php         per-team results, filter, masked passwords
  style.css           dark navy sidebar, Mastercard red and orange theme, Poppins
```
Sample data
Team	People	Phished	Rate
HR	4	3	75%
Marketing	3	1	33%
IT	2	0	0%
Engineering	1	0	0%
The bar chart also shows a clearly labelled industry benchmark (75 / 38 / 18 / 12)
so the chart has something real to compare against.
Setup on WAMP
Copy the folder `phishing-system` into `C:\wamp64\www\`.
Start WAMP. Make sure the MySQL service is green.
Open http://localhost/phpmyadmin, then Import and choose `database.sql`. It creates the database `phishing_db`.
Open http://localhost/phishing-system/login.php.
Log in with:
Email: `admin@mastercard.com`
Password: `admin123`
To reset all data, import `database.sql` again.
How to try one full attack
Go to Campaigns and create a campaign.
Open the campaign, tick the recipients and click Send.
Click Preview email, then Verify Account.
Type anything on the fake login page and submit.
You land on the training page. The employee status becomes Phished.
Check Results to see the new numbers and the captured action.
What I learned
How a phishing campaign is built and tracked from the attacker's side.
How one untrained click creates a full account compromise.
Why the 3-second rule (check the sender, the link and the urgency) stops most attacks.
How to read per-team data and push training to the team that needs it most.
Note
This is a training simulation made for a portfolio project. It is not affiliated with Mastercard.

Author
Chandrakumar Vishanan (SLIATE)
```

<img width="1365" height="691" alt="image" src="https://github.com/user-attachments/assets/95f5063c-e3d6-486a-a1ed-2a0697834913" />

```
