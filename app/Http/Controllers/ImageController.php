<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImageController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('or');

        $images = Image::where("order_id", $query)->get();

        return Inertia::render('images/index', ['savedimages' => $images, 'orderid' => $query]);
    }

    public function store(Request $request): RedirectResponse
    {

        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,svg,webp|max:10000',
        ]);

        $uploadedImages = [];

        try {
            $storePath = public_path('storage/orders/' . $request->order_id);
            if (!file_exists($storePath)) {
                mkdir($storePath, 0755, true);
            };
            if ($request->images) {
                foreach ($request->images as $imageFile) {
                    $filename = uniqid() . '.' . $imageFile->getClientOriginalExtension();
                    $imageFile->move($storePath, $filename);
                    $uploadedImages[] = Image::create([
                        'order_id' => $request->order_id,
                        'filename' => $filename,
                    ]);
                }
            }
            return redirect()->back()->with('success', 'Imagens enviadas com sucesso!');
        } catch (\Exception $e) {
            report($e);
            return redirect()->back()->with('error', 'Não foi possível enviar as imagens. Tente novamente.');
        }
    }

    public function destroy(Image $image)
    {
        $storePath = public_path('storage/orders/' . $image->order_id);
        if (file_exists($storePath . DIRECTORY_SEPARATOR . $image->filename)) {
            unlink($storePath . DIRECTORY_SEPARATOR . $image->filename);
        }
        $image->delete();
        return redirect()->back()->with('success', 'Imagem excluida com sucesso!');
    }
    
    // Delete image for id
    public function deleteImageOrder($aimage)
    {
        $imgorder = Image::findOrFail($aimage);

        $storePath = public_path('storage' . DIRECTORY_SEPARATOR . 'orders' . DIRECTORY_SEPARATOR . $imgorder->order_id);
        if (file_exists($storePath . DIRECTORY_SEPARATOR . $imgorder->filename)) {
            unlink($storePath . DIRECTORY_SEPARATOR . $imgorder->filename);
        }
        $imgorder->delete();
        return [
            'success' => true,
            'message' => 'Imagem deletada com sucesso!'
        ];
    }

    public function upload(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'filename' => 'required|string',
        ]);

        $image = base64_decode($request->filename, true);
        if ($image === false || @getimagesizefromstring($image) === false) {
            return response()->json([
                'success' => false,
                'message' => 'Imagem inválida',
            ], 422);
        }

        $storePath = public_path('storage/orders/' . $request->order_id);
        if (!file_exists($storePath)) {
            mkdir($storePath, 0755, true);
        };
        $filename = uniqid() . '.png';
        File::put($storePath . DIRECTORY_SEPARATOR . $filename, $image);
        Image::create([
            'order_id' => $request->order_id,
            'filename' => $filename
        ]);
        return [
            "success" => true,
            "message" => "Imagem salva com sucesso"
        ];
    }

    public function getImages(Request $request)
    {
        $images = Image::where("order_id", $request->order)->get();
        return [
            "success" => true,
            "result" => $images
        ];
    }
    
}
