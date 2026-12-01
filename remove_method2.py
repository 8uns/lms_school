#!/usr/bin/env python3
import os

proj = "/home/bund/Project/LMS_SMP_N1Halbar/lms_app"
controller_file = os.path.join(proj, "app", "Controllers", "Guru", "GuruBanksoalController.php")

with open(controller_file, "r") as f:
    lines = f.readlines()

# Find the method start and end
in_method = False
skip_until = 0
new_lines = []
i = 0
while i < len(lines):
    line = lines[i]
    if "public function getQuestionByClassAcademicYear" in line:
        in_method = True
        # Check if next line is "{" - this is the start
        if i + 1 < len(lines) and lines[i+1].strip() == "{":
            # Skip this line and the opening brace
            i += 2
            # Skip until we find the closing brace "}"
            brace_count = 1
            while i < len(lines) and brace_count > 0:
                stripped = lines[i].strip()
                if stripped == "{":
                    brace_count += 1
                elif stripped == "}":
                    brace_count -= 1
                    if brace_count == 0:
                        i += 1
                        break
                i += 1
            continue
        else:
            # Just the method name without brace on next line, skip to next method
            i += 1
            continue
    new_lines.append(line)
    i += 1

with open(controller_file, "w") as f:
    f.writelines(new_lines)

print("Done. Lines:", len(new_lines))
