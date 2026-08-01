<?php

    namespace App\Http\Controllers;

    use App\Http\Controllers\Controller;

    class WellcomeController extends Controller {
    
        public function index(){

            return $this->view("Wellcome.index"); //llama a la vista 
        }
    }

?>