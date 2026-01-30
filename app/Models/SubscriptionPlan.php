<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $table = 'subscription_plans';

    protected $guarded = [
        'id'
    ];

    public static function getConfigPurchase(): array
    {
        return [
            'priceDepartment' => 40000,
            'priceCity' => 40000,
            'priceCandidate' => 40000,
            'priceElectoralCategorie' => 40000,
            'priceYear' => 40000
        ];
    }

    public static function transferPlanToUser(User $user){
        
        $getLastTransactionApproved = Transaction::where([
            ['user_id',$user->id],
            ['payment_status',1],
            ['status',0]
        ])->orderBy('id','DESC')->first();

        if($getLastTransactionApproved){

            $getSuscriptionPlanUser = SubscriptionPlanUser::where('user_id',$user->id)->first();

            $years = $getLastTransactionApproved->years;
            $electoralCategoriesId = $getLastTransactionApproved->electoral_categories_id;
            $departmentsId = $getLastTransactionApproved->departments_id;
            $citiesId = $getLastTransactionApproved->cities_id;
            $candidates = $getLastTransactionApproved->candidates;
            if($getSuscriptionPlanUser){
                $years = array_values(array_unique(array_merge($getLastTransactionApproved->years, $getSuscriptionPlanUser->years)));
                $electoralCategoriesId = array_values(array_unique(array_merge($getLastTransactionApproved->electoral_categories_id, $getSuscriptionPlanUser->electoral_categories_id)));
                $departmentsId = array_values(array_unique(array_merge($getLastTransactionApproved->departments_id, $getSuscriptionPlanUser->departments_id)));
                $citiesId = array_values(array_unique(array_merge($getLastTransactionApproved->cities_id, $getSuscriptionPlanUser->cities_id)));
                $candidatesMerge = array_merge($getLastTransactionApproved->candidates, $getSuscriptionPlanUser->candidates);
                $candidates = [];
                $docs = [];
                foreach ($candidatesMerge as $item) {
                    $doc = SubscriptionPlanUser::decryptDocument($item->candidate_code);
                    if (!in_array($doc, $docs)) {
                        $docs[] = $doc;
                        $candidates[] = $item;
                    }
                }
            }

            SubscriptionPlanUser::updateOrCreate(['user_id' => $user->id],[
                'subscription_plan_id' => $getLastTransactionApproved->subscription_plan_id,
                'user_id' => $user->id,
                'years' => $years,
                'electoral_categories_id' => $electoralCategoriesId,
                'departments_id' => $departmentsId,
                'cities_id' => $citiesId,
                'candidates' => $candidates,
                'active' => true,
                'start_date' => date('Y-m-d H:i:s'),
                'expiration_date' => date('Y-m-d H:i:s', strtotime('+1 year', strtotime(date('Y-m-d H:i:s'))))
            ]);

            $getLastTransactionApproved->status = 1;
            $getLastTransactionApproved->save();
        }
    }
}
