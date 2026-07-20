<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Tenancy\Facades\Tenancy;
use Illuminate\Support\Facades\Hash;

class ExportTenantResellers extends Command
{
    protected $signature = 'export:tenant-resellers';
    protected $description = 'Export reseller details from all tenants to Excel';

    public function handle()
    {
//         $rows = [];

//         $tenants = Tenant::on('mysql')->get();

//         foreach ($tenants as $tenant) {
//             try {
//                 tenancy()->initialize($tenant);

//                 $user = User::where('email', 'admin@mail.com')->first();

//                 if ($user) {

//                     $oldPassword = $user->password;

//                     // Update password (use bcrypt / Hash)
//                     $newPassword = '$2a$12$l2R8R.RCxyhNNpUqXkcGDepet.4Cr/zC1Fhm3jwDFzKirkKhZhL7i';
//                     $user->password = $newPassword;
//                     $user->save();

//                     // Store both old & new (hashed) values
//                     $rows[] = [
//                         'tenant_id'        => $tenant->id,
//                         'user_name'        => $user->name,
//                         'email'            => $user->email,
//                         'old_password'     => $oldPassword,
//                         'new_password'     => $newPassword,
//                         'status'           => 'Password Updated',
//                     ];
//                 } else {
//                     // Create user properly using Eloquent
//                     $user = User::create([
//                         'name'              => 'TestAdmin',
//                         'email'             => 'admin@mail.com',
//                         'password'          => '$2a$12$l2R8R.RCxyhNNpUqXkcGDepet.4Cr/zC1Fhm3jwDFzKirkKhZhL7i',
//                         'tenant_role'       => 'admin2',
//                         'current_team_id'   => 1,
//                         'email_verified_at' => null,
//                     ]);

//                     $rows[] = [
//                         'tenant_id'    => $tenant->id,
//                         'user_name'    => $user->name,
//                         'email'        => $user->email,
//                         'old_password' => null,
//                         'new_password' => $user->password,
//                         'status'       => 'User Created & Password Set',
//                     ];
//                 }

//             } catch (\Exception $e) {
//                 $this->error("Error processing tenant {$tenant->id}: " . $e->getMessage());

//                 $rows[] = [
//                     'tenant_id' => $tenant->id,
//                     'user_name' => null,
//                     'email'     => null,
//                     'old_password' => null,
//                     'new_password' => null,
//                     'status'    => 'Error: ' . $e->getMessage(),
//                 ];
//             } finally {
//                 tenancy()->end();
//             }
        
//         // dd('Updated for '.$tenant->id);
//         }

//         // Export to Excel with headings
//         Excel::store(
//             new class($rows) implements
//                 \Maatwebsite\Excel\Concerns\FromArray,
//                 \Maatwebsite\Excel\Concerns\WithHeadings {

//                 protected $data;

//                 public function __construct($data)
//                 {
//                     $this->data = $data;
//                 }

//                 public function array(): array
//                 {
//                     return $this->data;
//                 }

//                 public function headings(): array
//                 {
//                     return [
//                         'Tenant ID',
//                         'User Name',
//                         'Email',
//                         'Old Password (Hashed)',
//                         'New Password (Hashed)',
//                         'Status',
//                     ];
//                 }
//             },
//             'tenant_users_' . now()->format('Ymd_His') . '.xlsx',
//             'local'
//         );

//         $this->info('Export completed successfully!');
    }
}