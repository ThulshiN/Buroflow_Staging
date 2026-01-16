<div class="flex space-x-2" style="    margin-top: 24px;margin-left: 10px;">
     <a href="#" class="btn btn-primary" wire:click="createCostCentre" style="background-color:#4F46E5; color:white"><span>Create</span></a>
     <a href="#" class="btn btn-primary" wire:click="closeCostCentre" style="background-color:#E4E5E8"><span>Close</span></a>


</div>

 {{-- <div class="flex space-x-2" style="    margin-top: 24px;margin-left: 10px;">
    <button class="btn btn-primary" wire:click="$emit('createCostCentre')" style="background-color:#4F46E5; color:white">Create</button>
    <button class="btn btn-secondary" wire:click="$emit('closeCostCentreForm')" style="background-color:#E4E5E8">Close</button>
</div> --}}

<style>

div label input {
   margin-right:100px;
}
body {
    font-family:sans-serif;
}

#ck-button {
    margin:4px;
    background-color:#EFEFEF;
    border-radius:4px;
    border:1px solid #D0D0D0;
    overflow:auto;
    float:left;
}

#ck-button {
    margin:4px;
    background-color:#EFEFEF;
    border-radius:4px;
    border:1px solid #D0D0D0;
    overflow:auto;
    float:left;
}

#ck-button:hover {
    margin:4px;
    background-color:#EFEFEF;
    border-radius:4px;
    border:1px solid red;
    overflow:auto;
    float:left;
    color:red;
}

#ck-button label {
    float:left;
    width:4.0em;
}

#ck-button label span {
    text-align:center;
    padding:3px 0px;
    display:block;
}

#ck-button label input {
    position:absolute;
    top:-20px;
}

#ck-button input:checked + span {
    background-color:#911;
    color:#fff;
}
    </style>
