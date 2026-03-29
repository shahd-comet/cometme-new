<?php

namespace App\Exports;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InternetUserExport implements FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithStyles
{
    protected $request;

    function __construct($request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $query = DB::table('internet_users')
            ->join('communities', 'internet_users.community_id', '=', 'communities.id')
            ->join('regions', 'communities.region_id', '=', 'regions.id')
            ->join('sub_regions', 'communities.sub_region_id', '=', 'sub_regions.id')
            ->leftJoin('households', 'internet_users.household_id', '=', 'households.id')
            ->leftJoin('public_structures', 'internet_users.public_structure_id', '=', 'public_structures.id')
            ->join('internet_statuses', 'internet_users.internet_status_id', '=', 'internet_statuses.id')
            ->leftJoin('internet_user_donors', 'internet_users.id', '=', 'internet_user_donors.internet_user_id')
            ->leftJoin('internet_cluster_communities', 'internet_cluster_communities.community_id', '=', 'communities.id')
            ->leftJoin('internet_clusters', 'internet_cluster_communities.internet_cluster_id', '=', 'internet_clusters.id')
            ->leftJoin('donors', 'internet_user_donors.donor_id', '=', 'donors.id')
            ->where('internet_users.is_archived', 0);

        if ($this->request->community) {
            $query->where("communities.english_name", $this->request->community);
        }

        if ($this->request->donor) {
            $query->where("internet_user_donors.donor_id", $this->request->donor);
        }

        if ($this->request->start_date) {
            $query->where("internet_users.start_date", ">=", $this->request->start_date);
        }

        return $query
            ->select(
                DB::raw('IFNULL(households.english_name, public_structures.english_name) as exported_value'),
                DB::raw('IFNULL(households.arabic_name, public_structures.arabic_name) as exported_value_arabic'),
                'communities.english_name as community_name',
                DB::raw('IFNULL(households.phone_number, public_structures.phone_number) as phone_number'),
                'internet_clusters.name as cluster_name',
                'regions.english_name as region',
                'sub_regions.english_name as sub_region',
                'internet_users.start_date',
                DB::raw('CASE WHEN internet_users.paid = 1 THEN "Yes" ELSE "No" END as paid'),
                DB::raw('CASE 
                    WHEN internet_users.is_hotspot = 1 AND internet_users.is_ppp = 0 THEN "Hotspot" 
                    WHEN internet_users.is_hotspot = 0 AND internet_users.is_ppp = 1 THEN "Broadband" 
                    ELSE NULL END AS system_type'),
                DB::raw('CASE WHEN internet_users.active = 1 THEN "Yes" ELSE "No" END as active'),
                DB::raw('CASE WHEN internet_users.is_expire = 1 THEN "Yes" ELSE "No" END as expire'),
                'internet_users.number_of_contract',
                'internet_users.last_purchase_date',
                DB::raw('CASE WHEN internet_users.expired_gt_than_30d = 1 THEN "Yes" ELSE "No" END as expired_gt_than_30d'),
                DB::raw('CASE WHEN internet_users.expired_gt_than_60d = 1 THEN "Yes" ELSE "No" END as expired_gt_than_60d'),
                DB::raw('group_concat(donors.donor_name) as donors'),
                DB::raw("CASE 
                    WHEN internet_users.public_structure_id IS NOT NULL THEN 'Public'
                    WHEN households.out_of_comet = 1 THEN 'Comet internal'
                    ELSE 'Household'
                END as contract_type")
            )
            ->groupBy('internet_users.id')
            ->get();
    }

    public function headings(): array
    {
        return [
            "Internet Holder",
            "Arabic Name",
            "Community",
            "Phone Number",
            "Cluster Name",
            "Region",
            "Sub Region",
            "Start Date",
            "Is Paid",
            "System Type",
            "Is Active",
            "Is Expire",
            "Number of Contracts",
            "Last Purchase Date",
            "Expired > 30",
            "Expired > 60",
            "Donors",
            "Contract Type"
        ];
    }

    public function title(): string
    {
        return 'Internet Users';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->setAutoFilter('A1:R1');

        return [
            1 => ['font' => ['bold' => true, 'size' => 12]],
        ];
    }
}
