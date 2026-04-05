<?php

namespace App\Http\Controllers;

use App\Imports\ProductImport;
use App\Imports\TransactionImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function index()
    {
        return view('import.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:products,transactions',
            'file' => 'required|mimes:xlsx,csv',
        ]);

        try {
            if ($request->type === 'products') {
                Excel::import(new ProductImport, $request->file('file'));
            } else {
                Excel::import(new TransactionImport, $request->file('file'));
            }

            return back()->with('success', 'Data imported successfully!');
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
