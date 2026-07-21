namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AdminFee;

class AdminFeeController extends Controller
{
    public function index()
    {
        $fees = AdminFee::all();
        return view('admin.admin_fees.index', compact('fees'));
    }

    public function create()
    {
        return view('admin.admin_fees.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'fee_name' => 'required|string|max:100',
            'amount' => 'required|numeric'
        ]);

        AdminFee::create($request->all());

        return redirect()->route('admin.admin_fees.index')->with('success', 'Admin Fee added successfully!');
    }

    public function edit($id)
    {
        $fee = AdminFee::findOrFail($id);
        return view('admin.admin_fees.edit', compact('fee'));
    }

    public function update(Request $request, $id)
    {
        $fee = AdminFee::findOrFail($id);

        $request->validate([
            'fee_name' => 'required|string|max:100',
            'amount' => 'required|numeric'
        ]);

        $fee->update($request->all());

        return redirect()->route('admin.admin_fees.index')->with('success', 'Admin Fee updated!');
    }

    public function destroy($id)
    {
        AdminFee::findOrFail($id)->delete();
        return back()->with('success', 'Admin Fee deleted!');
    }
}