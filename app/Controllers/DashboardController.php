<?php
declare(strict_types=1);
class DashboardController extends Controller {public function index():void {$this->requireAuth();$db=Database::connect();$t=new Task($db);$u=new User($db);$this->view('dashboard/index',['counts'=>$t->dashboardCounts(),'totalTasks'=>$t->count(),'totalUsers'=>$u->count(),'stats'=>$t->dashboardStats(),'latestTasks'=>$t->latest()]);}}
