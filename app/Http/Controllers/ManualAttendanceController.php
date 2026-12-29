<?php

namespace App\Http\Controllers;

use Auth;
use Crypt;
use Config;
use Session;
use App\User;
use DateTime;
use Redirect;
use DataTables;
use App\Models\HrmShift;
use Illuminate\Http\Request;
use App\Models\HrmAttendance;
use App\Models\HrmAttendanceData;
use App\Models\HrmEmployeeJobInfo;
use Illuminate\Support\Facades\DB;
use App\Models\HrmEmployeeCardCode;
use App\Models\HrmAttendanceComment;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\AttendanceDataProcessController;

class ManualAttendanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        //
    }


    public function manual_attendance()
    {

    $user_id = Auth::user()->id;
    $default_user_location = DB::select("SELECT b.id,b.location_name FROM `user_location` a JOIN hrm_location b ON a.`hrm_location_id`=b.id and a.`users_id`= $user_id AND a.`default_location`=1");

      return view('manual_attendance.manual_attandance_list')
       -> with('default_user_location',  $default_user_location) ;

    }

    public function manual_attendance_entry()
    {
      return view('manual_attendance.manual_attendance_entry');
    }

    public function manual_in()
    {

        $user_id = Auth::user()->id;
        $default_user_location = DB::select("SELECT b.id,b.location_name FROM `user_location` a JOIN hrm_location b ON a.`hrm_location_id`= b.id and a.`users_id`= $user_id AND a.`default_location`=1");


        return view('manual_attendance.manual_attendance_in')
        -> with('default_user_location',  $default_user_location) ;
    }

    public function manual_out()
    {
      return view('manual_attendance.manual_attendance_out');
    }

     public function manual_attendancelistdata(Request $request){

        $condition    = "";
        $date_from         = date('Y-m-d', strtotime(str_replace('-', '-', $request->date_from)));
        $date_to         = date('Y-m-d', strtotime(str_replace('-', '-', $request->date_to)));

        // dd($date_from, $date_to ,$condition);

        if ($request->location != 0) {
            $condition  = " AND cc.hrm_location_id = ".$request->location;
        }

        if (!empty($request->hrm_employee_id)) {
            $condition  = $condition." AND cc.hrm_employee_id = ".$request->hrm_employee_id;
        }



        $data = DB::select("SELECT
                                aa.id,
                                aa.hrm_employee_id,
                                Concat(hh.employee_name,' | ',ifnull(cc.employee_code, '')) as employee_name,
                                ee.depertment_name,
                                ff.designation_name,
                                gg.location_name,
                                aa.punch_date as punch_date,
                                aa.punch_time,
                                If(ii.entry_status=1,'OSD','Attendance') As typess,
                                ii.comment
                                ,
                                CONCAT(uu.name,' | ', ii.created_at) as users_name
                            FROM

                                hrm_attendance_raw_data aa
                                    JOIN
                                hrm_employee_job_info cc ON cc.hrm_employee_id = aa.hrm_employee_id and cc.employee_activity=1 and aa.data_from=2
                                and aa.punch_date between '$date_from' AND '$date_to'
                                $condition
                                    JOIN
                                hrm_depertment ee ON cc.hrm_depertment_id = ee.id
                                    JOIN
                                hrm_designation ff ON cc.hrm_designation_id = ff.id
                                    JOIN
                                hrm_location gg ON cc.hrm_location_id = gg.id
                                    JOIN
                                hrm_employee hh ON cc.hrm_employee_id = hh.id
                                    JOIN
                                hrm_attendance_comment ii On aa.id=ii.hrm_attendance_raw_data_id
                                 LEFT JOIN users uu ON ii.users_id = uu.id
                                GROUP BY aa.id
                               ORDER BY aa.id desc");

        return json_encode(array('data' => $data));

    }


    public function manual_inoutlistdata(Request $request)
    {
        $date         = date('Y-m-d', strtotime(str_replace('/', '-', $request->punch_date)));
        $punch_date   = $request->punch_date;

        $condition    = "AND a.active_status=1 ";

        if ($request->location != 0){
          $condition  = "AND b.hrm_location_id = ".$request->location;
        }

        if ($request->working_shift_id != 0){
          $condition  =  $condition . " AND d.id = ".$request->working_shift_id ;
        }

        if ($request->department_id != 0){
          $condition  =  $condition . " AND b.hrm_depertment_id = ".$request->department_id ;
        }

        if ($request->designation_id != 0) {
          $condition  =  $condition . " AND b.hrm_designation_id = ".$request->designation_id ;
        }

        if ($request->section_id != 0){
          $condition  =  $condition . " AND b.hrm_section_id = ".$request->section_id ;
        }

        if ($request->employee_name != 0){
          $condition  =  $condition . " AND b.hrm_employee_id = ".$request->employee_name ;
        }



        $plant_contition="";
        if ($request->plant_id != 0){
          // $condition  =  $condition . " AND b.hrm_plant_id = ".$request->plant_id ;
          $plant_contition = " JOIN hrm_plantwise_employee i ON b.id=i.hrm_employee_job_info_id AND b.hrm_plant_id = ".$request->plant_id;

        }

        // if ($request->status!=2){
        //   $status="d.start_time";
        // }else{
        //   $status="d.end_time";
        // }

        $data   = DB::select("SELECT
                                a.id,
                                concat(a.employee_name,' | ',b.employee_code) as employee_name,
                                e.depertment_name,
                                f.designation_name,
                                g.location_name,
                                '$punch_date' as punch_date,
                                d.start_time,
                                d.end_time,
                                d.shift_name
                            FROM
                                hrm_employee a
                                    JOIN
                                hrm_employee_job_info b ON b.hrm_employee_id = a.id and b.employee_activity=1
                                    $condition
                                    JOIN
                                hrm_employee_shift c ON c.hrm_employee_job_info_id = b.id And c.end_date IS NULL
                                    AND c.start_date <='$date'
                                    JOIN
                                hrm_shift d ON c.hrm_shift_id = d.id
                                    JOIN
                                hrm_depertment e ON b.hrm_depertment_id = e.id
                                    JOIN
                                hrm_designation f ON b.hrm_designation_id = f.id
                                    JOIN
                                hrm_location g ON b.hrm_location_id = g.id
                                    JOIN
                                hrm_employee_card_code h ON h.hrm_employee_job_info_id = b.id
                                $plant_contition

                            UNION
                                SELECT
                                a.id,
                                concat(a.employee_name,' | ',b.employee_code) as employee_name,
                                e.depertment_name,
                                f.designation_name,
                                g.location_name,
                                '$punch_date' as punch_date,
                                d.start_time,
                                d.end_time,
                                d.shift_name
                            FROM
                                hrm_employee a
                                    JOIN
                                hrm_employee_job_info b ON b.hrm_employee_id = a.id and b.employee_activity=1
                                $condition
                                    JOIN
                                hrm_employee_shift c ON c.hrm_employee_job_info_id = b.id And c.end_date IS NOT NULL
                                    AND '$date' between c.start_date AND c.end_date
                                    JOIN
                                hrm_shift d ON c.hrm_shift_id = d.id
                                    JOIN
                                hrm_depertment e ON b.hrm_depertment_id = e.id
                                    JOIN
                                hrm_designation f ON b.hrm_designation_id = f.id
                                    JOIN
                                hrm_location g ON b.hrm_location_id = g.id
                                    JOIN
                                hrm_employee_card_code h ON h.hrm_employee_job_info_id=b.id
                                $plant_contition
                            ");

        return json_encode(array('data' => $data));
    }

    public function manual_attendance_submit(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'employee_name' => 'required',
            'punch_time'    => 'required',
            'punch_date'    => 'required',
            'comment'    => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->to('/manual_attendance_entry')>withErrors($validator)->withInput();
        }

        $punch_from_date = date('Y-m-d', strtotime($request->punch_date));
        $punch_to_date = date('Y-m-d', strtotime($request->punch_to_date ? $request->punch_to_date : $request->punch_date));

        //Advance Date Attendance Check
        // if (date("Y-m-d") < $punch_to_date) {
        //     return redirect()->to('/manual_attendance_entry')->with('alert-danger', 'Advance Date Attendance is not Acceptable!');
        // }

        if($punch_from_date > $punch_to_date){
            return redirect()->to('/manual_attendance_entry')->with('alert-danger', 'Punch From Date is Greater Than Punch To Date.!');
        }

        $valid_status = 1;
        if($request->entry_status==2 && $request->punch_time=='00:00'){

              // return redirect()->to('/manual_attendance_entry')->with('alert-danger', 'Attendance punch data can not be 00:00.!');
            $valid_status = 0;
        }

        if($request->entry_status == "1" && $request->osd_status==1){
            $valid_status = 0;
        }

        $diff= date_diff(date_create($punch_from_date), date_create($punch_to_date))->format("%a") + 1;

        //------
        for ($x = 0; $x < $diff; $x++) {
            $punch_time          = $request->punch_time;
            //$punch_date          = date('Y-m-d', strtotime(str_replace('/', '-', $request->punch_date)));
            $punch_date          = date('Y-m-d', strtotime($punch_from_date. ' + '.$x.'days'));
            $punch_date_and_time = $punch_date." $punch_time"  ;
            $employee_id         = $request->employee_name;


            $location  = HrmEmployeeJobInfo::where('hrm_employee_id', $request->employee_name)
                                           ->where('employee_activity','=',1)->first();

            $code      = HrmEmployeeCardCode::where('hrm_employee_job_info_id', $location->id)->first();

            if (empty($code)){
               return redirect()->to('/employeecard')->with('alert-danger', 'This Employee has no finger code!');
            }

            if( $request->entry_status == "1" &&  $request->osd_status == "0"){

                $employee_shift = DB::SELECT(" SELECT c.* FROM hrm_employee_shift a
                                            JOIN hrm_employee_job_info b ON a.hrm_employee_job_info_id = b.id AND b.hrm_employee_id=$employee_id and a.end_date IS NULL and a.start_date<='$punch_date' JOIN hrm_shift c ON
                                            a.hrm_shift_id=c.id
                                            UNION
                                            SELECT c.* FROM hrm_employee_shift a JOIN hrm_employee_job_info b ON a.hrm_employee_job_info_id =b.id  AND b.hrm_employee_id=$employee_id and a.end_date IS NOT NULL AND '$punch_date' between a.start_date AND a.end_date JOIN hrm_shift c ON
                                            a.hrm_shift_id=c.id");
                $punch_time = $employee_shift[0]->start_time ;
            }

            DB::beginTransaction();


            $insert     = new HrmAttendance;
            $insert->device_no              = $code->device_id;
            $insert->employee_code          = $code->card_code;
            $insert->punch_date             = $punch_date;
            $insert->punch_time             = $punch_time;
            $insert->hrm_location_id        = $location->hrm_location_id;
            $insert->is_new                 = 1;
            $insert->hrm_employee_id        = $request->employee_name;
            $insert->data_from              = 2;
            $insert->valid                  = $valid_status;
            // if($request->entry_status == "1" && $request->osd_status==1){
            // }
            $insert->save();


            $insert_comment     = new HrmAttendanceComment;
            $insert_comment->comment                    = $request->comment;
            $insert_comment->hrm_attendance_raw_data_id = $insert->id;
            $insert_comment->entry_status               = $request->entry_status;
            $insert_comment->osd_time_status            = $request->osd_status;
            $insert_comment->users_id                   = Auth::user()->id;
            $insert_comment->created_at                 = now();
            $insert_comment->save();
            DB::commit();

            $this->recordActivity(
                 1,
                 'Created Manual Attendance Entry',
                 $insert,
                 $insert->id,
                 'hrm_attendance_raw_data'
            );
            //-------Data Process
            $attendance = new AttendanceDataProcessController();
            $attendance->attandanceProcess($location->hrm_location_id,$punch_date,$employee_id);
        }

        return redirect()->to('/manual_attendance')->with('alert-success', 'data has been successfully added!');
    }



    public function submitmanual_inout(Request $request)
    {
        //dd("ok..multi in");

        $count_row  = count($request->id);

        for($r = 0; $r <$count_row; $r++) {

            $start_time             = $request->start_time[$request->id[$r]];
            $end_time               = $request->end_time[$request->id[$r]];
            $punch_date             = date('Y-m-d', strtotime(str_replace('/', '-', $request->punch_date[$request->id[$r]])));
            $xmasDay                = new DateTime($punch_date.' 1 day');
            $punch_date_plus        = $xmasDay->format('Y-m-d');

            // $punch_date_and_time    = $punch_date." $punch_time"  ;
            $employee_id            = $request->id[$r];
            $shift_id               = 0;

            $shift_data  = DB::select("SELECT b.id,b.hrm_shift_id FROM hrm_employee_job_info a
                                          JOIN hrm_employee_shift b ON a.id=b.hrm_employee_job_info_id
                                          WHERE end_date IS NULL AND a.hrm_employee_id =  $employee_id ");
            $shift_id    = $shift_data[0]->id;
            $date_status = Hrmshift::find($shift_id = $shift_data[0]->hrm_shift_id);
            $date_status = $date_status->date_status;

            $location  = HrmEmployeeJobInfo::where('hrm_employee_id', $employee_id)
                                            ->where('employee_activity','=',1)->first();
            $code = HrmEmployeeCardCode::where('hrm_employee_job_info_id', $location->id)->first();

            if (empty($code)) {
                $request->session()->flash('alert-danger', 'Please Check This List,Some Employees has no finger code!');
                return Redirect()->back();
            }

            $insert_in     = new HrmAttendance;
            $insert_in->device_no              = $code->device_id;
            $insert_in->employee_code          = $code->card_code;
            $insert_in->punch_date             = $punch_date;
            $insert_in->punch_time             = $start_time;
            $insert_in->hrm_location_id        = $location->hrm_location_id;
            $insert_in->is_new                 = 1;
            $insert_in->hrm_employee_id        = $employee_id;
            $insert_in->data_from              = 2;
            $insert_in->save();

            $this->recordActivity(
                 1,
                 'Created Manual Attandance In Data Entry',
                 $insert_in,
                 $insert_in->id,
                 'hrm_attendance_raw_data'
            );

            $insert_in_comment     = new HrmAttendanceComment;
            $insert_in_comment->comment                    = "";
            $insert_in_comment->hrm_attendance_raw_data_id = $insert_in->id;
            $insert_in_comment->entry_status               = 2;
            $insert_in_comment->save();

            $insert_out     = new HrmAttendance;
            $insert_out->device_no              = $code->device_id;
            $insert_out->employee_code          = $code->card_code;
            if($date_status==1){
                $insert_out->punch_date             = $punch_date;
            }else{
                $insert_out->punch_date             = $punch_date_plus;
            }
            $insert_out->punch_time             = $end_time;
            $insert_out->hrm_location_id        = $location->hrm_location_id;
            $insert_out->is_new                 = 1;
            $insert_out->hrm_employee_id        = $employee_id;
            $insert_out->data_from              = 2;
            $insert_out->save();

            $this->recordActivity(
                 1,
                 'Created Manual Attandance Out Data Entry',
                 $insert_out,
                 $insert_out->id,
                 'hrm_attendance_raw_data'
            );

            $insert_out_comment     = new HrmAttendanceComment;
            $insert_out_comment->comment                    = "";
            $insert_out_comment->hrm_attendance_raw_data_id = $insert_out->id;
            $insert_out_comment->entry_status               = 2;
            $insert_out_comment->save();
        }

        return redirect()->to('/manual_attendance')
            ->with('alert-success', 'data has been successfully added!');
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */




    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }



    public function manual_attendance_delete(Request $request,$id){


        $cancel = HrmAttendance::find($id);

        if (empty($cancel)){
            session()->flash('alert-danger', 'Invalid Data !!');
            return Redirect()->back();
        }

        $this->recordActivity(
             1,
             'Deleted Manual Attandance',
             $cancel,
             $id,
             'hrm_attendance_raw_data'
        );



        DB::table('hrm_attendance_comment')->where('hrm_attendance_raw_data_id', '=', $id)->delete();
        DB::table('hrm_attendance_data')->where('row_data_id', '=', $id)->delete();
        DB::table('hrm_attendance_raw_data')->where('id', '=', $id)->delete();


        //-------Data Process
        $attendance = new AttendanceDataProcessController();
        $attendance->attandanceProcess($cancel->hrm_location_id,$cancel->punch_date,$cancel->hrm_employee_id);

        $request->session()->flash('alert-success', 'successfully deleted !');
        return Redirect::to('manual_attendance');

     // $hrm_employee_id  =$cancel->hrm_employee_id;
     // $attandance_date  =$cancel->attandance_date;
     // $punch_time       =$cancel->punch_time;
     // $punche_date_time = $attandance_date ." $punch_time";

     // dd($punche_date_time);

      // DB::table('log')->where('hrm_employee_id', '=', $hrm_employee_id)
      //                 ->where('punch_date',      '=', $attandance_date)
      //                 ->where('in_time',      '=', $punch_time)
      //                 ->delete();

      // DB::table('log')->where('hrm_employee_id', '=', $hrm_employee_id)
      //                 ->where('punch_date',      '=', $attandance_date)
      //                 ->where('out_time',        '=', $punch_time)
      //                 ->delete();


      // DB::table('hrm_ot_time')->where('hrm_employee_id',     '=', $hrm_employee_id)
      //                         ->where('attandance_date',     '=', $attandance_date)
      //                         ->where('punche_date_time',    '=', $punche_date_time)
      //                         ->delete();

      // DB::table('hrm_attendance')->where('hrm_employee_id',  '=', $hrm_employee_id)
      //                         ->where('punche_date',         '=', $attandance_date)
      //                         ->where('in_time',             '=', $punch_time)
      //                         ->delete();

      // DB::table('hrm_attendance')->where('hrm_employee_id',  '=', $hrm_employee_id)
      //                         ->where('punche_date',         '=', $attandance_date)
      //                         ->where('out_time',             '=', $punch_time)
      //                         ->delete();




    }




}
