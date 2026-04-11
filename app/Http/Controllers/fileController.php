<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\zodcityhouse;
use App\zodFiasTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use XBase\TableReader;
use ZipArchive;

class fileController extends Controller
{
    public function update(Request $request)
    {
        if ($request->isMethod('post')) {
            $zip = new ZipArchive();
            ini_set('max_execution_time', 120);
            $files = Storage::disk('fias')->files();
            foreach ($files as $file) {
                if (strpos($file, "DDROB") == 1) {
                    $mathces = [];
                    preg_match('/(?<=ADDROB)(\d*)(?=.DBF)/si', $file, $mathces);
                    $region = $mathces[0];
                    $table = new TableReader(storage_path(
                        'app/fias/' . $file
                    ));
                    $conv = "utf-8";
                    $from = 'cp866';
                    $limit = 10;
                    $limitctr = 0;
                    while (($record = $table->nextRecord()) && ($limitctr <= $limit)) {
                        $limitctr++;
                        echo $record->AOGUID;
                        echo "<br>";
                        echo mb_convert_encoding($record->SHORTNAME, $conv, $from);
                        echo "<br>";
                        echo mb_convert_encoding($record->OFFNAME, $conv, $from);
                        echo "<br>";
                    }
                }
            }
        }
    }

    public function updateindex(Request $request)
    {
        if ($request->isMethod('get')) {
            $zip = new ZipArchive();
            ini_set('max_execution_time', 0);
            $files = Storage::disk('fias')->files();
            $regctr = 0;
            foreach ($files as $file) {
                if (strpos($file, "OUSE") == 1) {
                    $mathces = [];
                    preg_match('/(?<=HOUSE)(\d*)(?=.DBF)/si', $file, $mathces);
                    $region = $mathces[0];
                    $regctr++;
                    $table = new TableReader(storage_path(
                        'app/fias/' . $file
                    ));
                    echo $records = $this->dbase_numrecords(storage_path(
                        'app/fias/' . $file
                    ));
                    $conv = "utf-8";
                    $from = 'cp866';
                    $limit = 10;
                    $limitctr = 0;
                    while ($record = $table->nextRecord()) {
                        if (Storage::disk('manage')->exists('stop.txt')) {
                            Storage::disk('manage')->delete('stop.txt');
                            Storage::disk('manage')->delete('pending.txt');
                            exit;
                        }

                        $limitctr++;
                        $street_id = \App\zodCityStreet::where('fias', $record->AOGUID)->first();
                        Storage::disk('manage')->put('pending.txt', $file . '/' . $region . "/86/" . $regctr . "/" . $limitctr . "/" . $records . "/" . $street_id . "/" . $record->AOGUID);
                        if ($street_id) {
                            $street_id = $street_id->row_id != "" ? $street_id->row_id : 0;
                        } else {
                            $street_id = 0;
                        }
                        $flight = new zodcityhouse;
                        $flight->postalcode = trim(mb_convert_encoding($record->POSTALCODE, $conv, $from)) == "" ? 0 : trim(mb_convert_encoding($record->POSTALCODE, $conv, $from));
                        $flight->aoguid = DB::connection()->getPdo()->quote(trim(mb_convert_encoding($record->AOGUID, $conv, $from)));
                        $flight->streetid = trim(mb_convert_encoding($street_id, $conv, $from));
                        $flight->buildnum = DB::connection()->getPdo()->quote(trim(mb_convert_encoding($record->BUILDNUM, $conv, $from)));
                        $flight->housenum = DB::connection()->getPdo()->quote(trim(mb_convert_encoding(($record->HOUSENUM), $conv, $from)));
                        $flight->save();
                    }
                }
            }
            Storage::disk('manage')->delete('pending.txt');
        }
    }

    function upadteFiasTypes()
    {
        $table = new TableReader(storage_path(
            'app/fias/SOCRBASE.DBF'
        ));

        $conv = "utf-8";
        $from = 'cp866';

        while ($record = $table->nextRecord()) {
            echo "Try...";
            $fiastypes = new zodFiasTypes;
            $fiastypes->code = trim(mb_convert_encoding($record->KOD_T_ST, $conv, $from));
            $fiastypes->name = trim(mb_convert_encoding($record->SCNAME, $conv, $from));
            $fiastypes->fullname = trim(mb_convert_encoding($record->SOCRNAME, $conv, $from));
            $fiastypes->level = trim(mb_convert_encoding($record->LEVEL, $conv, $from));
            $fiastypes->save();
        }
        echo "Done!";
    }

    function dbase_numrecords($dbfname)
    {
        $fdbf = fopen($dbfname, 'r');
        $fields = array();
        $buf = fread($fdbf, 32);
        $header = unpack("VRecordCount/vFirstRecord/vRecordLength", substr($buf, 4, 8));
        echo $dbfname . "</br>";
        print $header['RecordCount'];
        echo "</br>____________</br>";
        fclose($fdbf);
    }
}
