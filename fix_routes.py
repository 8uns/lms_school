#!/usr/bin/env python3
import os
import sys

proj = "/home/bund/Project/LMS_SMP_N1Halbar/lms_app"
routes_file = os.path.join(proj, "routes", "web.php")

with open(routes_file, "r") as f:
    content = f.read()

# Fix 1: Remove duplicate /admin/rombel-siswa/([0-9]*) route
# This route maps to index() which doesn't take an ID parameter properly
old_route1 = "Router::add('GET', '/admin/rombel-siswa/([0-9]*)', AdminStudentclassesController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage rombel siswa"
new_route1 = ""
if old_route1 in content:
    content = content.replace(old_route1, new_route1)
    print("Fixed route: /admin/rombel-siswa/([0-9]*)")
else:
    print("Route 1 not found (already handled?)")

# Fix 2: /admin/penugasan-guru/([0-9]*) should map to updatePenugasanGuru, not index
old_route2 = "Router::add('GET', '/admin/penugasan-guru/([0-9]*)', AdminTeacherassignmentsController::class, 'index', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage penugasan guru"
new_route2 = "Router::add('GET', '/admin/penugasan-guru/([0-9]*)', AdminTeacherassignmentsController::class, 'updatePenugasanGuru', [AuthMiddleware::class,  RoleMiddleware::class . ':Admin']); // menu manage penugasan guru\n    // Route for updating existing penugasan guru"
if old_route2 in content:
    content = content.replace(old_route2, new_route2)
    print("Fixed route: /admin/penugasan-guru/([0-9]*)")
else:
    print("Route 2 not found (already handled?)")

with open(routes_file, "w") as f:
    f.write(content)

print("Routes fixed successfully")
