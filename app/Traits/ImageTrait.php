<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;
// use Intervention\Image\Facades\Image;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GDDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;

trait ImageTrait {

    public static function get_image($field, $directory = null, $priority = 'original', $inital = 'no-image.png') {
        // Image default
        $img['src'] = asset('assets/images/'.$inital);
        $img['path'] = 'assets/images/'.$inital;

        if ($directory)
            $dir = 'storage/'.$directory;
        else {
            // Explode to get directory and original filename
            $exp_dir = explode('/', $field);
            $path_old = join('/', array_slice($exp_dir, 0, -1));
            $field = $exp_dir[count($exp_dir)-1];
            $dir = 'storage/'.$path_old;
        }
        
        if ($priority == 'original' or $priority == null) {
            // Image thumbnail options ('ORI - MD - SM')
            if ($field and file_exists(public_path($dir.'/'.$field))) {
                $img['src'] = asset($dir.'/'.$field);
                $img['path'] = $dir.'/'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/md-'.$field))) {
                $img['src'] = asset($dir.'/md-'.$field);
                $img['path'] = $dir.'/md-'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/sm-'.$field))) {
                $img['src'] = asset($dir.'/sm-'.$field);
                $img['path'] = $dir.'/sm-'.$field;
            }
        }
        elseif ($priority == 'medium') {
            // Image thumbnail options ('MD - ORI - SM')
            if ($field and file_exists(public_path($dir.'/md-'.$field))) {
                $img['src'] = asset($dir.'/md-'.$field);
                $img['path'] = $dir.'/md-'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/'.$field))) {
                $img['src'] = asset($dir.'/'.$field);
                $img['path'] = $dir.'/'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/sm-'.$field))) {
                $img['src'] = asset($dir.'/sm-'.$field);
                $img['path'] = $dir.'/sm-'.$field;
            }
        }
        elseif ($priority == 'small') {
            // Image thumbnail options ('SM - MD - ORI')
            if ($field and file_exists(public_path($dir.'/sm-'.$field))) {
                $img['src'] = asset($dir.'/sm-'.$field);
                $img['path'] = $dir.'/sm-'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/md-'.$field))) {
                $img['src'] = asset($dir.'/md-'.$field);
                $img['path'] = $dir.'/md-'.$field;
            }
            elseif ($field and file_exists(public_path($dir.'/'.$field))) {
                $img['src'] = asset($dir.'/'.$field);
                $img['path'] = $dir.'/'.$field;
            }
        }
        return $img;
    }

    // public static function make_photo_md($dir, $image_name) {
    //     $manager = new ImageManager(new GDDriver());
    //     $path_ori = 'storage/'.$dir.'/'.$image_name;
    //     $image_name_md = "md-".$image_name;
    //     // Resize image md 
    //     $image_md = $manager->read($path_ori);
    //     $image_md->cover(416, 504)->save('storage/'.$dir.'/'.$image_name_md);
    // }

    // public static function make_image_multi($dir, $image_name, $md = [true, 'res' => [365, 305]], $sm = [true, 'res' => [170, 112]]) { // for path using
    public static function make_image_multi($dir, $image, $image_name, $md = [true, 'res' => [365, 305]], $sm = [true, 'res' => [170, 112]]) { // for file using
        $manager = new ImageManager(new GDDriver());

        // $path_ori = 'storage/'.$dir.'/'.$image_name; // for path using
        if ($md[0] == true) {
            $w = $md['res'][0];
            $h = $md['res'][1];
            // Resize image md 
            $image_name_md = "md-".$image_name;
            $image_md = $manager->read($image->path());
            $image_md->cover($w, $h)->save('storage/'.$dir.'/'.$image_name_md); // 765, 504 | 548, 458 | 612, 404
        }
        if ($sm[0] == true) {
            $w = $sm['res'][0];
            $h = $sm['res'][1];
            // Resize image sm 
            $image_name_sm = "sm-".$image_name;
            $image_sm = $manager->read($image->path());
            $image_sm->cover($w, $h)->save('storage/'.$dir.'/'.$image_name_sm); // 170, 112 | 200, 110 | 170, 112
        }
    }

    public static function delete_image_multi($dir_old, $image_old) {
        if (Storage::disk('public')->exists($dir_old.'/'.$image_old)) 
            Storage::disk('public')->delete($dir_old.'/'.$image_old);
        if (Storage::disk('public')->exists($dir_old.'/md-'.$image_old)) 
            Storage::disk('public')->delete($dir_old.'/md-'.$image_old);
        if (Storage::disk('public')->exists($dir_old.'/sm-'.$image_old)) 
            Storage::disk('public')->delete($dir_old.'/sm-'.$image_old);
    }
    
    public static function delete_directory($path) {
        if (Storage::disk('public')->exists($path)) Storage::disk('public')->deleteDirectory($path);
    }

    public static function move_file($dir_old, $file_name, $dir_new) {
        if ($dir_old != $dir_new) {
            $path_old = $dir_old."/".$file_name;
            $path_new = $dir_new."/".$file_name;
            if (Storage::disk('public')->exists($path_old)) {
                if (Storage::disk('public')->copy($path_old, $path_new)) {
                    Storage::disk('public')->delete($path_old);
                }
            }
            
            $path_old_md = $dir_old."/md-".$file_name;
            $path_new_md = $dir_new."/md-".$file_name;
            if (Storage::disk('public')->exists($path_old_md)) {
                if (Storage::disk('public')->copy($path_old_md, $path_new_md)) {
                    Storage::disk('public')->delete($path_old_md);
                }
            }
            
            $path_old_sm = $dir_old."/sm-".$file_name;
            $path_new_sm = $dir_new."/sm-".$file_name;
            if (Storage::disk('public')->exists($path_old_sm)) {
                if (Storage::disk('public')->copy($path_old_sm, $path_new_sm)) {
                    Storage::disk('public')->delete($path_old_sm);
                }
            }
        }
    }
    
}