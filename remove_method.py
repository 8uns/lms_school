#!/usr/bin/env python3
import os

proj = "/home/bund/Project/LMS_SMP_N1Halbar/lms_app"
controller_file = os.path.join(proj, "app", "Controllers", "Guru", "GuruBanksoalController.php")

with open(controller_file, "r") as f:
    content = f.read()

# The method to remove
old_method = '''    public function getQuestionByClassAcademicYear($classroom_id, $academic_year_id)
    {
        $data['page'] = 'Bank Soal';
        $data['subpage'] = 'Soal';
        $data['full_name'] = Session::get('full_name');
        $data['role'] = Session::get('role');
        $data['sidebar'] = Sidebar::get()[$_SESSION['role']];
        // $data['classsubject'] = $this->question_bank_service->getCalassAndSubject();

        $this->renderDashboard('/guru/bank-soal-by-class-academicyear', $data);
    }

'''

# Check if the old method exists
if old_method in content:
    content = content.replace(old_method, "")
    with open(controller_file, "w") as f:
        f.write(content)
    print("Method getQuestionByClassAcademicYear removed successfully")
else:
    print("Method not found - checking for partial match...")
    # Try to find the method even if indentation differs
    if "public function getQuestionByClassAcademicYear" in content:
        print("Found method, but exact match not found - need manual removal")
        # Show context around the method
        import re
        match = re.search(r'public function getQuestionByClassAcademicYear.*?\n    \}\n', content, re.DOTALL)
        if match:
            print("Found at position:", match.start())
            print("Context:", content[match.start():match.start()+200])
    else:
        print("Method not found at all")
