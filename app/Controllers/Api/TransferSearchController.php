<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\TransferVehicle;
use App\Models\TransferLocation;
use App\Models\TransferPassengerCategory;

class TransferSearchController extends Controller
{
    public function search(Request $request, Response $response): void
    {
        $originId = (int) $request->input('origin_id');
        $destinationId = (int) $request->input('destination_id');
        $serviceType = $request->input('service_type', 'private');
        $date = $request->input('date', '');
        $time = $request->input('time', '');

        // Validação
        if (!$originId || !$destinationId) {
            $this->json(['error' => 'Origem e destino são obrigatórios.'], 400);
            return;
        }

        if ($originId === $destinationId) {
            $this->json(['error' => 'Origem e destino devem ser diferentes.'], 400);
            return;
        }

        // Buscar categorias de passageiros e calcular totais
        $categoryModel = new TransferPassengerCategory();
        $categories = $categoryModel->getActive();

        $totalPax = 0;
        $needsWheelchair = false;

        foreach ($categories as $cat) {
            $fieldName = $cat['field_name'];
            $qty = (int) $request->input($fieldName, '0');
            $totalPax += $qty;

            // Detectar se precisa de acessibilidade (slug contém 'cadeirante')
            if ($qty > 0 && stripos($cat['slug'], 'cadeirante') !== false) {
                $needsWheelchair = true;
            }
        }

        // Fallback: tentar campos legados
        if ($totalPax < 1) {
            $totalPax = (int) $request->input('adults', '1')
                      + (int) $request->input('children', '0')
                      + (int) $request->input('infants', '0');
        }

        if ($totalPax < 1) {
            $this->json(['error' => 'Pelo menos 1 passageiro é necessário.'], 400);
            return;
        }

        // Buscar veículos disponíveis
        $vehicleModel = new TransferVehicle();
        $scope = $request->input('scope') === 'multi' ? 'multi' : 'standard';
        $vehicles = $vehicleModel->searchAvailable($originId, $destinationId, $totalPax, $serviceType, $needsWheelchair, $scope);

        // Buscar nomes dos locais
        $locationModel = new TransferLocation();
        $origin = $locationModel->find($originId);
        $destination = $locationModel->find($destinationId);

        $results = [];
        foreach ($vehicles as $vehicle) {
            // Verificar capacidade disponível para o dia solicitado
            $bookedPax = 0;
            if (!empty($date)) {
                $bookedPax = (int) $this->db->fetchColumn(
                    "SELECT COALESCE(SUM(adults + children + infants), 0) FROM transfer_bookings WHERE vehicle_id = ? AND date = ? AND status != 'cancelled'",
                    [(int) $vehicle['id'], $date]
                );
            }
            $maxCapacity = (int) $vehicle['max_passengers'];
            $remainingCapacity = max(0, $maxCapacity - $bookedPax);

            $results[] = [
                'id' => $vehicle['id'],
                'title' => $vehicle['title'],
                'description' => $vehicle['description'],
                'image' => $vehicle['image'],
                'vehicle_type' => $vehicle['vehicle_type'],
                'max_passengers' => $maxCapacity,
                'max_luggage' => (int) $vehicle['max_luggage'],
                'price' => $vehicle['calculated_price'],
                'duration' => (int) ($vehicle['duration'] ?? 0),
                'route_id' => (int) $vehicle['route_id'],
                'remaining_capacity' => $remainingCapacity,
                'is_full' => $remainingCapacity < $totalPax,
            ];
        }

        $this->json([
            'success' => true,
            'origin' => $origin['title'] ?? '',
            'destination' => $destination['title'] ?? '',
            'total_pax' => $totalPax,
            'service_type' => $serviceType,
            'results' => $results,
            'count' => count($results),
        ]);
    }
}
