<?php

use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\CampaignAggregateTally;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentIntervention;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignAssignment;
use App\Models\CampaignIndividualRecord;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignReport;
use App\Models\CampaignReportActivity;
use App\Models\CampaignResource;
use App\Models\CampaignResourceAllocation;
use App\Models\CampaignResourceMovement;
use App\Models\CampaignTarget;
use App\Models\CampaignWard;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\Disease;
use App\Models\Guardian;
use App\Models\HealthEducationArticle;
use App\Models\HealthWorkerAssignment;
use App\Models\Intervention;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Media;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Township;
use App\Models\User;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\VaccineRequest;
use App\Models\VaccineStockTransaction;
use App\Models\Ward;

return [
    'models' => [
        User::class => [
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

        HealthWorkerAssignment::class => [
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

        Ward::class => [
            'township' => ['label' => 'name'],
            'eager_load' => [
                'township:id,name,district_id,latitude,longitude',
                'township.district:id,name,state_id',
                'township.district.state:id,name',
            ],
        ],

        Township::class => [
            'district' => ['label' => 'name'],
            'eager_load' => [
                'district:id,name,state_id',
                'district.state:id,name',
            ],
        ],
        VaccineRequest::class => [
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

        VaccinationSession::class => [
            'village' => ['label' => 'name'],
            'creator' => ['label' => 'name'],
            'status' => ['label' => 'label'],
            'eager_load' => [
                'village:id,name',
                'creator:id,first_name,middle_name,last_name',
                'status:id,key,value,label',
            ],
        ],

        Child::class => [
            'guardian' => ['label' => 'full_name'],
            'sexValue' => ['label' => 'label'],
            'eager_load' => [
                'guardian:guardian_id,user_id,full_name,phone,email,ward_id',
                'sexValue:id,key,value,label',
            ],
        ],

        VaccinationSchedule::class => [
            'status' => ['label' => 'label'],
            'eager_load' => [
                'status:id,key,value,label',
            ],
        ],

        VaccineStockTransaction::class => [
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

        Guardian::class => [
            'ward' => ['label' => 'name'],
            'eager_load' => [
                'ward:id,township_id,name',
            ],
        ],

        ChildRegistration::class => [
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

        HealthEducationArticle::class => [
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
        Role::class => [
            'permissions' => ['label' => 'name'],
            'users' => ['label' => 'name'],
            'eager_load' => [
                'permissions:id,name,guard_name',
                'users:id,first_name,middle_name,last_name,email',
            ],
        ],

        Permission::class => [
            'roles' => ['label' => 'name'],
            'eager_load' => [
                'roles:id,name,guard_name',
            ],
        ],

        Organization::class => [
            'clientProfiles' => ['label' => 'user.name'],
            'eager_load' => [
                'clientProfiles:id,user_id,organization_id',
                'clientProfiles.user:id,first_name,middle_name,last_name,email',
            ],
        ],

        ClientProfile::class => [
            'user' => ['label' => 'name'],
            'organization' => ['label' => 'name'],
            'eager_load' => [
                'user:id,first_name,middle_name,last_name,email',
                'organization:id,name',
            ],
        ],

        Media::class => [
            'mediable' => ['label' => 'id'],
            'eager_load' => ['mediable'],
        ],

        Message::class => [
            'eager_load' => [],
        ],

        CommonTable::class => [
            'eager_load' => [],
        ],

        MasterDataCategory::class => [
            'items' => ['label' => 'value'],
            'eager_load' => [
                'items:id,master_data_category_id,key,value,label,is_active,sort_order',
            ],
        ],

        MasterDataItem::class => [
            'category' => ['label' => 'name'],
            'eager_load' => [
                'category:id,key,name',
            ],
        ],

        Campaign::class => [
            'disease' => ['label' => 'name'],
            'status' => ['label' => 'label'],
            'creator' => ['label' => 'name'],
            'eager_load' => [
                'disease:disease_id,name',
                'status:id,master_data_category_id,key,value,label',
                'status.category:id,key',
                'creator:id,first_name,middle_name,last_name,email',
                'campaignInterventions:campaign_intervention_id,campaign_id,intervention_id,assessment_required,resource_required,recording_mode,is_active',
                'campaignInterventions.intervention:intervention_id,name,slug',
                'campaignWards:campaign_ward_id,campaign_id,ward_id',
                'campaignWards.ward:id,township_id,name',
            ],
        ],

        Disease::class => [
            'eager_load' => [],
        ],

        Intervention::class => [
            'eager_load' => [],
        ],

        CampaignIntervention::class => [
            'eager_load' => [
                'intervention:intervention_id,name,slug',
                'campaign:campaign_id,campaign_code,name,status_value_id',
                'campaign.status:id,master_data_category_id,key,value,label',
                'campaign.status.category:id,key',
            ],
        ],

        CampaignWard::class => [
            'eager_load' => [
                'ward:id,township_id,name,name_local',
                'ward.township:id,name,district_id',
                'ward.township.district:id,name,state_id',
                'ward.township.district.state:id,name',
                'campaign:campaign_id,campaign_code,name,status_value_id',
                'campaign.status:id,master_data_category_id,key,value,label',
                'campaign.status.category:id,key',
            ],
        ],

        CampaignAssignment::class => [
            'eager_load' => [
                'campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignWard.ward:id,township_id,name',
                'campaignWard.campaign:campaign_id,campaign_code,name,campaign_type,disease_id,starts_on,ends_on,status_value_id',
                'campaignWard.campaign.disease:disease_id,name',
                'campaignWard.campaign.status:id,master_data_category_id,key,value,label',
                'healthWorker:id,first_name,middle_name,last_name,email',
                'assignedBy:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'status.category:id,key',
            ],
        ],

        CampaignAssessment::class => [
            'eager_load' => [
                'campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id,assignment_version',
                'campaignAssignment.campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignAssignment.campaignWard.ward:id,township_id,name',
                'campaignAssignment.healthWorker:id,first_name,middle_name,last_name,email',
                'status:id,master_data_category_id,key,value,label',
                'status.category:id,key',
                'submittedBy:id,first_name,middle_name,last_name,email',
                'reviewedBy:id,first_name,middle_name,last_name,email',
                'supersedes',
                'interventionEstimates:campaign_assessment_intervention_id,campaign_assessment_id,campaign_intervention_id,estimated_target_count,findings,risk_details',
                'interventionEstimates.campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'interventionEstimates.campaignIntervention.intervention:intervention_id,name',
            ],
        ],

        CampaignAssessmentIntervention::class => [
            'eager_load' => [
                'campaignAssessment:campaign_assessment_id,campaign_assignment_id,revision,status_value_id,assessment_date',
                'campaignAssessment.status:id,master_data_category_id,key,value,label',
                'campaignAssessment.status.category:id,key',
                'campaignAssessment.campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id,assignment_version',
                'campaignAssessment.campaignAssignment.campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'campaignIntervention.intervention:intervention_id,name',
            ],
        ],

        CampaignAssessmentWaiver::class => [
            'eager_load' => [
                'campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignWard.ward:id,township_id,name',
                'campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'campaignIntervention.intervention:intervention_id,name',
                'recordedBy:id,first_name,middle_name,last_name',
                'supersedes',
                'individualRecords:campaign_individual_record_id,campaign_activity_id,recorded_at,outcome_key,participant_ref',
                'aggregateTallies:campaign_aggregate_tally_id,campaign_activity_id,metric_key,category,unit,quantity,tallied_at',
            ],
        ],

        CampaignPlanApproval::class => [
            'eager_load' => [
                'status:id,master_data_category_id,key,value,label',
                'status.category:id,key',
                'submittedBy:id,first_name,middle_name,last_name',
                'reviewedBy:id,first_name,middle_name,last_name',
                'supersedes',
                'targets:campaign_target_id,campaign_plan_approval_id,campaign_ward_id,campaign_intervention_id,target_count,source_assessment_intervention_id,source_waiver_id',
                'targets.campaignWard:campaign_ward_id,campaign_id,ward_id',
                'targets.campaignWard.ward:id,township_id,name',
                'targets.campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'targets.campaignIntervention.intervention:intervention_id,name',
                'targets.sourceAssessmentIntervention:campaign_assessment_intervention_id,campaign_assessment_id,campaign_intervention_id,estimated_target_count',
                'targets.sourceAssessmentIntervention.campaignAssessment:campaign_assessment_id,campaign_assignment_id,revision,status_value_id',
                'targets.sourceAssessmentIntervention.campaignAssessment.campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id',
                'targets.sourceAssessmentIntervention.campaignAssessment.campaignAssignment.campaignWard:campaign_ward_id,campaign_id,ward_id',
                'targets.sourceWaiver:campaign_assessment_waiver_id,campaign_ward_id,campaign_intervention_id,decision,recorded_at',
            ],
        ],

        CampaignTarget::class => [
            'eager_load' => [
                'planApproval:campaign_plan_approval_id,campaign_id,plan_version,status_value_id',
                'planApproval.status:id,master_data_category_id,key,value,label',
                'planApproval.status.category:id,key',
                'campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignWard.ward:id,township_id,name',
                'campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'campaignIntervention.intervention:intervention_id,name',
                'sourceAssessmentIntervention:campaign_assessment_intervention_id,campaign_assessment_id,campaign_intervention_id,estimated_target_count',
                'sourceAssessmentIntervention.campaignAssessment:campaign_assessment_id,campaign_assignment_id,revision,status_value_id',
                'sourceAssessmentIntervention.campaignAssessment.status:id,master_data_category_id,key,value,label',
                'sourceAssessmentIntervention.campaignAssessment.status.category:id,key',
                'sourceAssessmentIntervention.campaignAssessment.campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id,assignment_version',
                'sourceAssessmentIntervention.campaignAssessment.campaignAssignment.campaignWard:campaign_ward_id,campaign_id,ward_id',
                'sourceWaiver:campaign_assessment_waiver_id,campaign_ward_id,campaign_intervention_id,decision,recorded_at',
                'supersedes',
            ],
        ],

        CampaignActivity::class => [
            'eager_load' => [
                'campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id',
                'campaignAssignment.healthWorker:id,first_name,middle_name,last_name',
                'campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'campaignIntervention.intervention:intervention_id,name',
                'campaignTarget:campaign_target_id,campaign_plan_approval_id,campaign_ward_id,campaign_intervention_id,target_count',
                'status:id,key,value,label',
                'recordedBy:id,first_name,middle_name,last_name',
                'supersedes',
            ],
        ],

        CampaignIndividualRecord::class => [
            'eager_load' => [],
        ],

        CampaignAggregateTally::class => [
            'eager_load' => [],
        ],

        CampaignReport::class => [
            'eager_load' => [
                'campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id',
                'campaignAssignment.healthWorker:id,first_name,middle_name,last_name',
                'status:id,key,value,label',
                'submittedBy:id,first_name,middle_name,last_name',
                'reviewedBy:id,first_name,middle_name,last_name',
                'supersedes',
                'reportActivities:campaign_report_activity_id,campaign_report_id,campaign_activity_id',
                'reportActivities.campaignActivity:campaign_activity_id,campaign_assignment_id,campaign_intervention_id,campaign_target_id,activity_at',
            ],
        ],

        CampaignReportActivity::class => [
            'eager_load' => [
                'campaignActivity:campaign_activity_id,campaign_assignment_id,campaign_intervention_id,campaign_target_id,activity_at',
            ],
        ],

        CampaignResource::class => [
            'eager_load' => [
                'vaccine:vaccine_id,vaccine_name',
            ],
        ],

        CampaignResourceAllocation::class => [
            'eager_load' => [
                'campaignWard:campaign_ward_id,campaign_id,ward_id',
                'campaignWard.ward:id,township_id,name',
                'campaignIntervention:campaign_intervention_id,campaign_id,intervention_id',
                'campaignIntervention.intervention:intervention_id,name',
                'campaignResource:campaign_resource_id,resource_kind,name,unit,vaccine_id',
                'campaignResource.vaccine:vaccine_id,vaccine_name',
                'campaignTarget:campaign_target_id,campaign_plan_approval_id,campaign_ward_id,campaign_intervention_id,target_count',
                'campaignTarget.planApproval:campaign_plan_approval_id,campaign_id,plan_version,status_value_id',
                'campaignTarget.planApproval.status:id,master_data_category_id,key,value,label',
                'campaignTarget.planApproval.status.category:id,key',
                'status:id,master_data_category_id,key,value,label',
                'status.category:id,key',
                'submittedBy:id,first_name,middle_name,last_name,email',
                'reviewedBy:id,first_name,middle_name,last_name,email',
                'supersedes',
            ],
        ],

        CampaignResourceMovement::class => [
            'eager_load' => [
                'allocation:campaign_resource_allocation_id,campaign_ward_id,campaign_intervention_id,campaign_resource_id,campaign_target_id,allocation_version',
                'campaignAssignment:campaign_assignment_id,campaign_ward_id,health_worker_id',
                'recordedBy:id,first_name,middle_name,last_name',
                'vaccineStockTransaction:transaction_id,batch_id,village_id,transaction_type_value_id,quantity_change,transaction_date',
                'relatedMovement',
                'relatedMovements',
                'batch:batch_id,vaccine_id,batch_number,expiry_date',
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
