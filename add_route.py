#!/usr/bin/env python3
import os
import sys

proj = "/home/bund/Project/LMS_SMP_N1Halbar/lms_app"
routes_file = os.path.join(proj, "routes", "web.php")

# Read current content
with open(routes_file, "r") as f:
    content = f.read()

# Define the new route
new_route = '''
// Create bank soal (store)
Router::add('POST', '/guru/bank-soal/store', GuruBanksoalController::class, 'store', [AuthMiddleware::class,  RoleMiddleware::class . ':Guru']); // create bank soal
'''

# Check if route already exists
if "'/guru/bank-soal/store'" in content:
    print("Route already exists")
    sys.exit(0)

# Check if Router::run() exists
if "Router::run();" not in content:
    print("ERROR: Router::run() not found")
    sys.exit(1)

# Insert before Router::run()
content = content.replace("Router::run();", new_route + "Router::run();")

# Write back
with open(routes_file, "w") as f:
    f.write(content)

print("Route added successfully")
