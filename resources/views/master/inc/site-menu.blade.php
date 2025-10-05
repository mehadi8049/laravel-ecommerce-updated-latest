
@php
//    $categories = App\Models\Category::with('subcategory')->whereStatus(1)->orderby('serial','asc')->take(8)->get();
   $categories = App\Models\Category::with('subcategory')->whereStatus(1)->orderby('serial','asc')->get();
    $links = json_decode($menus->menus, true);
 
@endphp

<nav class="site-menu">
    <ul>
        @foreach ($categories as $key => $pcategory)
        @php
            $href = route('front.catalog').'?category='.$pcategory->slug;
            @endphp
        @if ($pcategory->subcategory->count() > 0)
             <li class="t-h-dropdown">
                    <a class="main-link" href="{{route('front.catalog').'?category='.$pcategory->slug}}">{{$pcategory->name}}<i class="icon-chevron-down"></i></a>

                    <div class="t-h-dropdown-menu">
                        @foreach ($pcategory->subcategory as $scategory)

                            @php
                                $l2Href = route('front.catalog').'?subcategory='.$scategory->slug;
                                
                            @endphp             
                        
                            @if ($scategory->childcategory->count() > 0)
                                <div class="dropdown-wrapper">
                                    <a class="@if($l2Href == URL::current()) active @endif right-dropdown-toggle" href="{{$l2Href}}">
                                        <i class="icon-chevron-right pr-2"></i>
                                        {{$scategory->name}}
                                    </a>
                                    <div class="t-h-right-dropdown-menu">
                                        <ul>
                                            @foreach ($scategory->childcategory as $item)
                                                 @php
                                                    $l3Href = route('front.catalog').'?childcategory='.$item->slug;
                                                    
                                                @endphp 
                                                <li>
                                                    <a class="@if($l3Href == URL::current()) active @endif"
                                                     href="{{  $l3Href }}">{{ $item->name }}</a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>

                            @else
                                <a class="@if($l2Href == URL::current() ) active  @endif" href="{{$l2Href}}">
                                    <i class="icon-chevron-right pr-2"></i>
                                    {{$scategory->name}}
                                </a>
                            @endif
                        @endforeach
                    </div>

                </li>
        @else
            <li class="@if($href == URL::current() ) active f @endif">
                <a href="{{ $href }}">{{$pcategory->name}}</a>
            </li>
        @endif
        @endforeach


        @foreach ($links as $link)
            @php
             $href = Helper::getHref($link); 
            
            @endphp

            @if (!array_key_exists("children",$link))
                <li class="@if($href == URL::current() ) active @endif">
                    <a class="pl-2" href="{{ $link["href"] == null ? $href : $link["href"] }}" target="{{$link["target"]}}">{{$link["text"]}}</a>
                </li>
            @else
                <li class="t-h-dropdown">
                    <a class="main-link" href="{{$href}}" {{$link["target"]}}>{{$link["text"]}}<i class="icon-chevron-down"></i></a>

                    <div class="t-h-dropdown-menu">
                        @foreach ($link["children"] as $level2)

                        @php
                            $l2Href = Helper::getHref($level2);
                            
                        @endphp
                        
                        <a class="@if($l2Href == URL::current() ) active  @endif" href="{{$l2Href}}" target="{{$level2["target"]}}">
                            <i class="icon-chevron-right pr-2"></i>
                            {{$level2["text"]}}
                        </a>
                        @endforeach
                    </div>

                </li>
            @endif

        @endforeach
    </ul>
</nav>