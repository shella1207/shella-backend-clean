<?php

namespace App\Http\Controllers\LandingPage;

use App\FilePaths\ImagePath;
use App\FilePaths\VideoPath;
use App\ResourceLib\Helpers\FileHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\LandingPage\PageResource;
use App\Models\LandingPage\Page;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $pages = Page::all();
        if ($pages) return response()->json(["data" => PageResource::make($pages)]);
        else abort(401);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect('/admin/business-settings/business-setup/landing-page-settings');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return redirect('/admin/business-settings/business-setup/landing-page-settings');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $pages = Page::find($id);
        if ($pages) return response()->json(["data" => PageResource::make($pages)]);
        else abort(401);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $req, string $id)
    {

        return redirect('/admin/business-settings/business-setup/landing-page-settings');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $page = Page::find($id);
        if ($page) {
            $page->page = $req->page ?? $page->page;
            $page->page_en = $req->page_en ?? $page->page_en;
            foreach ($page->PageItems as $index => $item) {
                if ($item->type == 'slider-media') {
                    $files = array();
                    foreach (json_decode($item->value) as $old) {
                        if ($old) {
                            $files[$old->name] = $old->type;
                        }
                    }

                    if ($request->items[$index] && array_key_exists('items', $request->items[$index])) {
                        $objs = $request->items[$index]['items'];
                        $arr = array();

                        foreach ($objs as $i => $ob) {

                            $file = new FileHelper($ob['value'], ImagePath::landingPage->value, array_key_exists('type', $ob) ? $ob['type'] : 'image/');
                            //dd($file->newfile->name, $files);
                            if (array_key_exists($file->newfile->name, $files)) {
                                unset($files[$file->newfile->name]);
                            }
                            //dd($file);
                            if ($file) {
                                if ($file->saveInPublic()) {
                                    $obj = new \stdClass();

                                    $obj->type = $file->newfile->fileType;
                                    $obj->name = $file->newfile->name;
                                    array_push($arr, $obj);
                                }
                            }
                        }

                        foreach ($files as $oldName) {
                            if ($oldName) {
                                $f = new FileHelper($oldName, ImagePath::landingPage->value);
                                $f->deleteFromPublic();
                            }
                        }

                        $item->value = json_encode($arr);
                        $item->save();
                    } else {
                        $item->value = "[]";
                        $item->save();
                    }
                } else if ($item->type == 'text') {
                    $item->value = $request->items[$index]['value'];
                    $item->value_en = $request->items[$index]['value_en'];
                    $item->save();
                } else if ($item->type == 'image' || $item->type == 'img') {

                    if (array_key_exists('value', $request->items[$index])) {
                        $img =  $request->items[$index]['value'];
                        if ($item->value && $item->value != $img) {
                            $f = new FileHelper($item->value, ImagePath::landingPage->value);
                            $f->deleteFromPublic();
                        }

                        $fileService = new FileHelper($img, ImagePath::landingPage->value);
                        if ($fileService->saveInPublic()) $img = $fileService->newfile->name;
                        else $img = "";
                    } else $img = "";
                    $item->value = $img;
                    $item->value_en = $img;
                    $item->save();
                } else if ($item->type == 'video') {
                    if (array_key_exists('value', $request->items[$index])) {
                        $video =  $request->items[$index]['value'];
                        if ($item->value && $item->value != $video) {
                            $f = new FileHelper($item->value, VideoPath::landingPage->value);
                            $f->deleteFromPublic();
                        }

                        $fileService = new FileHelper($video, VideoPath::landingPage->value);
                        if ($fileService->saveInPublic()) $video = $fileService->newfile->name;
                        else $video  = "";
                    } else $video = "";
                    $item->value = $video;
                    $item->value_en = $video;
                    $item->save();
                } else if ($item->type == 'object') {
                    $ob = json_decode($item->value);
                    $files = array();
                    if ($ob->type == 'benefitsCards') {
                        foreach ($ob->cards as $o) {
                            $files[$o->img] = "";
                            //$f = new FileHelper($o->img, ImagePath::landingPage->value);
                            //$f->deleteFromPublic();
                        }
                        $ob->cards = array();
                    } else if ($ob->type == 'appDownload' || $ob->type == 'qaydha') {
                        foreach ($ob->items as $o) {
                            if ($o->type == 'img') {
                                $files[$o->value] = "";
                                //$f = new FileHelper($o->value, ImagePath::landingPage->value);
                                //$f->deleteFromPublic();
                            }
                        }
                        $ob->items = array();
                    } else if ($ob->type == 'SocialMedia') {
                        $ob->items = array();
                    } else if ($ob->type == 'registrationCards') {
                        foreach ($ob->cards as $o) {
                            if ($o && $o->items) {
                                foreach ($o->items as $itt) {
                                    if ($itt->type == 'img') {
                                        $files[$itt->value] = "";
                                        //$f = new FileHelper($itt->value, ImagePath::landingPage->value);
                                        //$f->deleteFromPublic();
                                    }
                                }
                            }
                        }
                        $ob->cards = array();
                    }

                    //dd($request->items[$index]['cards']);
                    if (array_key_exists('cards', $request->items[$index])) {
                        foreach ($request->items[$index]['cards'] as $i => $it) {
                            if (array_key_exists('img', $it)) {
                                $fileService = new FileHelper($it['img'], ImagePath::landingPage->value);
                                if ($fileService->saveInPublic()) {
                                    $it['img'] = $fileService->newfile->name;
                                    unset($files[$fileService->newfile->name]);
                                }
                                else $it['img'] = "";
                            } else $it['img'] = "";

                            $card = new \stdClass();

                            $card->type = "benefitCard";
                            $card->img = $it['img'];
                            $card->title = $it['title'];
                            $card->title_en = $it['title_en'];
                            $card->description = $it['description'];
                            $card->description_en = $it['description_en'];

                            array_push($ob->cards, $card);
                        }
                    } else if (array_key_exists('items', $request->items[$index])) {
                        foreach ($request->items[$index]['items'] as $i => $it) {
                            if ($it['type'] == 'img') {
                                if (array_key_exists('value', $it)) {
                                    $fileService = new FileHelper($it['value'], ImagePath::landingPage->value);
                                    if ($fileService->saveInPublic()) {
                                        $it['value'] = $fileService->newfile->name;
                                        unset($files[$fileService->newfile->name]);
                                    }
                                    else $it['value'] = '';
                                } else $it['value'] = '';
                            }

                            $card = new \stdClass();

                            $card->type = $it['type'];
                            $card->key = $it['key'];
                            $card->key_en = $it['key_en'];
                            $card->value = array_key_exists('value', $it) ? $it['value'] : '';
                            if ($it['type'] == 'text' && array_key_exists('value_en', $it)) $card->value_en = $it['value_en'];

                            array_push($ob->items, $card);
                        }
                    } else if (array_key_exists('registrationCards', $request->items[$index])) {
                        foreach ($request->items[$index]['registrationCards'] as  $it) {
                            $newCard = new \stdClass();
                            $newCard->type = 'registrationCard';
                            $newCard->items = array();
                            foreach ($it['items'] as $i => $card) {
                                if ($card['type'] == 'img') {
                                    if (array_key_exists('value', $card)) {
                                        $fileService = new FileHelper($card['value'], ImagePath::landingPage->value);
                                        if ($fileService->saveInPublic()){
                                             $card['value'] = $fileService->newfile->name;
                                            unset($files[$fileService->newfile->name]);
                                        }
                                        else $card['value'] = '';
                                    } else $card['value'] = '';
                                }

                                $cardItem = new \stdClass();
                                $cardItem->type = $card['type'];
                                $cardItem->key = $card['key'];
                                $cardItem->key_en = $card['key_en'];
                                $cardItem->value = array_key_exists('value', $card) ? $card['value'] : '';
                                if ($card['type'] == 'text' && array_key_exists('value_en', $card)) $cardItem->value_en = $card['value_en'];

                                array_push($newCard->items, $cardItem);
                            }
                            array_push($ob->cards, $newCard);
                        }
                    }
                    $item->value = json_encode($ob);
                    $item->save();
                    foreach ($files as $oldName) {
                        if ($oldName) {
                            $f = new FileHelper($oldName, ImagePath::landingPage->value);
                            $f->deleteFromPublic();
                        }
                    }
                }
            }
            $page->save();
        }
        return redirect('/admin/business-settings/business-setup/landing-page-settings?page=' . $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return redirect('/admin/business-settings/business-setup/landing-page-settings');
    }
}
