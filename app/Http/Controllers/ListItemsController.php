<?php

namespace App\Http\Controllers;

use App\Http\Requests\Storelist_itemsRequest;
use App\Http\Requests\Updatelist_itemsRequest;
use App\Models\listItem;

class ListItemsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Storelist_itemsRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(listItem $list_items)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(listItem $list_items)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Updatelist_itemsRequest $request, listItem $list_items)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(listItem $list_items)
    {
        //
    }
}
