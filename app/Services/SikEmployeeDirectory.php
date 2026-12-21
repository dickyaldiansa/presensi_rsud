<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SikEmployeeDirectory
{
    public function query(): Builder
    {
        // SIK menyimpan identitas di pegawai; barcode.id merujuk ke pegawai.id.
        // EXISTS menghindari duplikasi pegawai yang mempunyai beberapa barcode.
        return DB::connection('legacy')->table('pegawai as p')
            ->leftJoin('departemen as d', 'd.dep_id', '=', 'p.departemen')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('barcode as b')->whereColumn('b.id', 'p.id'))
            ->select('p.id', 'p.nik', 'p.nama', 'p.jbtn', 'p.departemen', 'd.nama as nama_departemen');
    }

    public function paginate(?string $search): LengthAwarePaginator
    {
        $employees = $this->query()
            ->when(filled($search), fn ($query) => $query->where(fn ($query) => $query
                ->where('p.nama', 'like', '%'.$search.'%')
                ->orWhere('p.nik', 'like', '%'.$search.'%')
                ->orWhere('d.nama', 'like', '%'.$search.'%')
                ->orWhere('p.departemen', 'like', '%'.$search.'%')))
            ->orderBy('p.nama')->orderBy('p.id')->paginate(15)->withQueryString();

        $accounts = User::where('is_admin', false)
            ->whereIn('employee_id', $employees->getCollection()->pluck('nik')->map(fn ($nik) => trim((string) $nik)))
            ->with(['office', 'shift', 'employeeCategory', 'pendingFacePhotoRequest'])->get()->keyBy('employee_id');

        $employees->setCollection($employees->getCollection()->map(function ($row) use ($accounts) {
            $nik = trim((string) $row->nik);
            // Salinan model hanya untuk tampilan; tidak menulis ke database SIK atau akun lokal.
            $employee = isset($accounts[$nik]) ? clone $accounts[$nik] : new User;
            $employee->employee_id = $nik;
            $employee->name = $row->nama;
            $employee->department = $row->nama_departemen ?: $row->departemen;
            $employee->position = $row->jbtn;

            return $employee;
        }));

        return $employees;
    }
}
