<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(){
        try{
            $data = [
                'pageTitle' => "Dashboard"
            ];
            return view('dashboard.index', $data);
        }catch(Exception $e){
            return $e->getMessage();
        }
    }
}
