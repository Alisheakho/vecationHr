<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Leave;
use Illuminate\View\View;

class PrintController extends Controller
{
    public function employees(): View
    {
        $employees = Employee::with(['rank', 'branch', 'latestLeave', 'leaveBalances', 'leaves'])->get();

        return view('print.employees', compact('employees'));
    }

    public function leaves(): View
    {
        $leaves = Leave::with(['employee.branch', 'employee.rank'])->latest('start_date')->get();

        return view('print.leaves', compact('leaves'));
    }

    public function leaveOrder(Leave $leave): View
    {
        $leave->load(['employee.branch', 'employee.rank', 'approver']);

        return view('print.leave-order', compact('leave'));
    }
}
