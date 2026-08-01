<?php

    namespace App\Http\Controllers;

    use App\Http\Controllers\Controller;
    use App\Http\Models\User;
    use App\Http\Interfaces\IHome;

    class HomeController extends Controller {
        protected IHome $homeService;
    
        public function __construct(IHome $homeService)
        {
            $this->homeService = $homeService;
        }

        public function index()
        {
            //return $this->homeService->showView();
            // Datos de prueba para la vista TagC
            
            return $this->view("home", [
                'title'       => 'Home TagC',
                'name'        => 'Juan',
                'isAdmin'     => true,
                'items'       => ['PHP', 'TagC', 'NanoCore', 'Laravel'],
                'htmlContent' => '<strong>Texto en negrita</strong>',
            ]);
        }
    }

?>