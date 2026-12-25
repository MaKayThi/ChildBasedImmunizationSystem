<?php

return [
    'models' => [
    App\Models\User::class => [
        'roles' => ['label' => 'name'],
        'media' => ['label' => 'url'],
        'clientProfiles' => ['label' => 'id'],
        'eager_load' => [
            'roles:id,name,guard_name',
            'roles.permissions:id,name,guard_name',
            'media:id,mediable_id,mediable_type,url',
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.organization:id,name',
        ],
    ],

    App\Models\HealthWorkerAssignment::class => [
    'healthWorker' => ['label' => 'name'],
    'ward' => ['label' => 'name'],
    'assignedBy' => ['label' => 'name'],

        'eager_load' => [
            'healthWorker:id,first_name,middle_name,last_name,email',
            'ward:id,township_id,name',
            'ward.township:id,name,district_id',
            'ward.township.district:id,name,state_id',
            'ward.township.district.state:id,name',
            'assignedBy:id,first_name,middle_name,last_name,email',
        ],
    ],


    App\Models\Ward::class => [
    'township' => ['label' => 'name'],
    'eager_load' => [
        'township:id,name,district_id,latitude,longitude',
        'township.district:id,name,state_id',
        'township.district.state:id,name',
        ],
    ],

    App\Models\Township::class => [
    'district' => ['label' => 'name'],
    'eager_load' => [
        'district:id,name,state_id',
        'district.state:id,name',
        ],
    ],
        App\Models\VaccineRequest::class => [
        'village' => ['label' => 'name'],
        'requester' => ['label' => 'name'],
        'status' => ['label' => 'label'],
        'items' => ['label' => 'request_item_id'],
        'eager_load' => [
            'village:id,name',
            'requester:id,first_name,middle_name,last_name,email',
            'status:id,key,value,label',
            'session:session_id,session_name,session_date,village_id',
            'session.village:id,name',
            'items:request_item_id,request_id,vaccine_id,children_requiring_count,required_doses,available_stock,requested_quantity,approved_quantity,received_quantity,notes',
            'items.vaccine:vaccine_id,vaccine_name',
        ],
    ],

        App\Models\VaccinationSession::class => [
        'village' => ['label' => 'name'],
        'creator' => ['label' => 'name'],
        'status' => ['label' => 'label'],
        'eager_load' => [
            'village:id,name',
            'creator:id,first_name,middle_name,last_name',
            'status:id,key,value,label',
        ],
    ],

        App\Models\Child::class => [
            'guardian' => ['label' => 'full_name'],
            'sexValue' => ['label' => 'label'],
            'eager_load' => [
            'guardian:guardian_id,user_id,full_name,phone,email,ward_id',
            'sexValue:id,key,value,label',
        ],
    ],

    App\Models\VaccinationSchedule::class => [
        'status' => ['label' => 'label'],
        'eager_load' => [
            'status:id,key,value,label',
        ],
    ],

    App\Models\VaccineStockTransaction::class => [
        'batch' => ['label' => 'batch_number'],
        'village' => ['label' => 'name'],
        'transactionType' => ['label' => 'label'],
        'performer' => ['label' => 'name'],
        'eager_load' => [
            'batch:batch_id,vaccine_id,batch_number,expiry_date,minimum_stock_level',
            'batch.vaccine:vaccine_id,vaccine_name',
            'village:id,name',
            'transactionType:id,key,value,label',
            'performer:id,first_name,middle_name,last_name',
        ],
    ],

        App\Models\Guardian::class => [
            'ward' => ['label' => 'name'],
            'eager_load' => [
            'ward:id,township_id,name',
        ],
    ],

        App\Models\ChildRegistration::class => [
            'parent' => ['label' => 'name'],
            'ward' => ['label' => 'name'],
            'sexValue' => ['label' => 'label'],
            'reviewer' => ['label' => 'name'],
            'eager_load' => [
                'parent:id,first_name,middle_name,last_name,email',
                    'ward:id,township_id,name',
                    'sexValue:id,key,value,label',
                    'reviewer:id,first_name,middle_name,last_name,email',
        ],
    ],

        App\Models\HealthEducationArticle::class => [
        'author' => ['label' => 'name'],
        'category' => ['label' => 'label'],
        'status' => ['label' => 'label'],
        'media' => ['label' => 'url'],

        'eager_load' => [
        'author:id,first_name,middle_name,last_name,email',
        'category:id,key,value,label',
        'status:id,key,value,label',
        'media',
        ],
    ],
    App\Models\Role::class => [
        'permissions' => ['label' => 'name'],
        'users' => ['label' => 'name'],
        'eager_load' => [
            'permissions:id,name,guard_name',
            'users:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\Permission::class => [
        'roles' => ['label' => 'name'],
        'eager_load' => [
            'roles:id,name,guard_name',
        ],
    ],

    App\Models\Organization::class => [
        'clientProfiles' => ['label' => 'user.name'],
        'eager_load' => [
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.user:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\ClientProfile::class => [
        'user' => ['label' => 'name'],
        'organization' => ['label' => 'name'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'organization:id,name',
        ],
    ],

    App\Models\Media::class => [
        'mediable' => ['label' => 'id'],
        'eager_load' => ['mediable'],
    ],

    App\Models\Message::class => [
        'eager_load' => [],
    ],

    App\Models\CommonTable::class => [
        'eager_load' => [],
    ],

    App\Models\MasterDataCategory::class => [
        'items' => ['label' => 'value'],
        'eager_load' => [
            'items:id,master_data_category_id,key,value,label,is_active,sort_order',
        ],
    ],

    App\Models\MasterDataItem::class => [
        'category' => ['label' => 'name'],
        'eager_load' => [
            'category:id,key,name',
        ],
    ],

    
    ],
    'parent_portal' => [
        'residential_address' => [
            'ward:id,township_id,name',
            'ward.township:id,name',
        ],
        'vaccination_sessions' => [
            'status:id,key,value,label',
            'village:id,township_id,name',
            'village.township:id,name',
            'vaccines.vaccine:vaccine_id,vaccine_name',
        ],
        'child_due_schedules' => [
            'child:child_id,full_name',
            'vaccine:vaccine_id,vaccine_name',
        ],
    ],
];
