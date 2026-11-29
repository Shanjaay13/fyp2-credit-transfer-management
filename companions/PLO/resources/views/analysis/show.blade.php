@extends('layouts.app')

@section('content')
    <div class="flex flex-col w-full pl-0 md:p-4 md:space-y-4">
        <!-- Back button and header -->
        <div class="container-fluid py-3">
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <div class="flex justify-between items-center flex-wrap">
                    <div class="flex items-center mb-2">
                        <a href="{{ route('marks.show', $module->id) }}"
                            class="text-orange-500 hover:text-orange-600 mr-3 text-2xl">
                            <i class="fas fa-arrow-circle-left hide-in-pdf"></i>
                        </a>
                        <h2 class="text-2xl font-bold text-orange-500 mb-0">[{{$module->semester->name}}]{{ $module->module_code }}{{ $module->module_name }} - Learning Outcome
                            Analysis</h2>
                    </div>
                    <div class="flex flex-wrap gap-2 hide-in-pdf">
                        <a href="{{ route('marks.edit', $module->id) }}"
                            class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg transition duration-200">
                            <i class="fas fa-edit mr-2"></i>Edit Marks
                        </a>
                        <a href="{{ route('export.analysis', $module->id) }}"
                            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            <i class="fas fa-file-excel mr-2"></i>Export Analysis
                        </a>
						<a href="javascript:void(0);" onclick="saveAsPDF();" 
                            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition duration-200">
                            <i class="fas fa-file-excel mr-2"></i>Save As PDF
                        </a>
                    </div>
                </div>
            </div>
			
			
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow-md p-4">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Overall Performance</h3>
                    <div class="text-3xl font-bold text-orange-500">{{ $overall_achievement }}%</div>
                    <div class="text-sm text-gray-500">Average CLO Achievement</div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-4">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Passing Rate</h3>
                    <div class="text-3xl font-bold text-green-600">{{ $passing_rate }}%</div>
                    <div class="text-sm text-gray-500">Students Passing</div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-4">
                    <h3 class="text-lg font-semibold text-gray-700 mb-2">Students</h3>
                    <div class="text-3xl font-bold text-blue-600">{{ $total_students }}</div>
                    <div class="text-sm text-gray-500">Total Enrolled</div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <!--div class="sticky top-0 bg-white shadow-sm z-20 mb-4">
                <div class="flex overflow-x-auto py-2 space-x-4">
                    <button 
                        class="tab-button whitespace-nowrap px-4 py-2 rounded-lg bg-orange-100 text-orange-600 font-medium">
                       
                    </button>
                    <button onclick="switchTab('clo')"
                        class="tab-button whitespace-nowrap px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100 font-medium">
                        CLO Analysis
                    </button>
                    @if ($plos->count() > 0)
                        <button onclick="switchTab('plo')"
                            class="tab-button whitespace-nowrap px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-100 font-medium">
                            PLO Analysis
                        </button>
                    @endif
                </div>
            </div-->

            <!-- Grade Distribution Tab -->
            <div id="grade-tab" class="tab-content bg-white rounded-lg shadow-md p-6 mb-6">
				
				 <h3 class="text-xl font-bold text-gray-800 mb-2">STUDENTS' OVERALL ACHIEVEMENT</h3>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="h-[360px]">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Graphs</h3>
                        <canvas id="gradeChart"></canvas>
                    </div>

                    <div class="overflow-y-auto" style="max-height: 550px;">
                        <h4 class="text-lg font-semibold text-gray-700 mb-3">Grade Summary</h4>
                        <table class="min-w-full bg-white rounded-lg">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="py-2 px-4 text-left text-sm font-medium text-gray-500 uppercase tracking-wider">
                                        Grade</th>
                                    <th
                                        class="py-2 px-4 text-left text-sm font-medium text-gray-500 uppercase tracking-wider">
                                        Students</th>
                                    <th
                                        class="py-2 px-4 text-left text-sm font-medium text-gray-500 uppercase tracking-wider">
                                        Percentage</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($grades as $grade => $count)
                                    <tr>
                                        <td class="py-2 px-4 font-semibold">{{ $grade }}</td>
                                        <td class="py-2 px-4">{{ $count }}</td>
                                        <td class="py-2 px-4">
                                            {{ $total_students > 0 ? round(($count / $total_students) * 100, 1) : 0 }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="mt-4 bg-gray-50 p-4 rounded-lg">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-medium text-gray-700">Total Students:</span>
                                <span class="font-bold text-orange-500">{{ $total_students }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="font-medium text-gray-700">Passing Rate:</span>
                                <span class="font-bold text-green-600">{{ $passing_rate }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
			
			<div class="pdf-show" style="margin-top:600px;display:none;"></div>
			
            <!-- CLO Analysis Tab -->
            <div id="clo-tab" class="tab-content  bg-white rounded-lg shadow-md p-6 mb-6">
                <h3 class="text-xl font-bold text-gray-800 mb-2">CLO Achievement Analysis</h3>
                <p class="text-gray-600 mb-4">Percentage represents the average pass rate of students in assessments mapping
                    to each CLO</p>

                <div class="overflow-x-auto shadow rounded-lg">
                    <table class="min-w-full bg-white">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="py-3 px-4 text-left text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                    CLO</th>
                                @foreach ($assessments as $assessment)
                                    <th
                                        class="py-3 px-4 text-center text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                        {{ $assessment->assessment_name }}</th>
                                @endforeach
                                <th
                                    class="py-3 px-4 text-center text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                    Average</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @php
                                $overall_total_pass_rate = 0;
                                $overall_count = 0;
                            @endphp
                            @foreach ($clos as $clo)
                                <tr class="hover:bg-gray-50">
                                    <th class="py-3 px-4 text-left font-semibold">CLO{{ $clo->clo_number }}
                                    </th>
                                    @php
                                        $total_pass_rate = 0;
                                        $count = 0;
                                    @endphp
                                    @foreach ($assessments as $assessment)
                                        @php
                                            $show_pass_rate =
                                                isset($assessment_clo_mappings[$assessment->id]) &&
                                                in_array($clo->id, $assessment_clo_mappings[$assessment->id]);
                                        @endphp
                                        <td class="py-3 px-4 text-center">
                                            @if ($show_pass_rate)
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm">
                                                    {{ $assessment_pass_rates[$assessment->id] }}%
                                                </span>
                                                @php
                                                    $total_pass_rate += $assessment_pass_rates[$assessment->id];
                                                    $count++;
                                                @endphp
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    @php
                                        $clo_average = $count > 0 ? round($total_pass_rate / $count) : 0;
                                    @endphp
                                    <td class="py-3 px-4 text-center">
                                        <span class="font-bold text-orange-500">{{ $clo_average }}%</span>
                                    </td>
                                </tr>
                                @php
                                    if ($count > 0) {
                                        $overall_total_pass_rate += $clo_average;
                                        $overall_count++;
                                    }
                                @endphp
                            @endforeach
                            <tr class="bg-gray-100 font-bold">
                                <td class="py-3 px-4" colspan="{{ count($assessments) + 1 }}">CLOs Overall Achievement</td>
                                <td class="py-3 px-4 text-center">
                                    @php
                                        $overall_achievement =
                                            $overall_count > 0 ? round($overall_total_pass_rate / $overall_count) : 0;
                                        $grade = '';
                                        if ($overall_achievement >= 90) {
                                            $grade = 'A+';
                                        } elseif ($overall_achievement >= 80) {
                                            $grade = 'A';
                                        } elseif ($overall_achievement >= 75) {
                                            $grade = 'A-';
                                        }elseif ($overall_achievement >= 70) {
                                            $grade = 'B+';
                                        }elseif ($overall_achievement >= 65) {
                                            $grade = 'B';
                                        }elseif ($overall_achievement >= 60) {
                                            $grade = 'B-';
                                        } elseif ($overall_achievement >= 55) {
                                            $grade = 'C+';
                                        } elseif ($overall_achievement >= 50) {
                                            $grade = 'C';
                                        } else {
                                            $grade = 'F';
                                        }
                                        
                                        
                                    @endphp
                                    <span class="text-orange-600">{{ $overall_achievement }}% </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
				

			
            <!-- PLO Analysis Tab -->
            @if ($plos->count() > 0)
                <div id="plo-tab" class="tab-content  bg-white rounded-lg shadow-md p-6">
				
                    <h3 class="text-xl font-bold text-gray-800 mb-2">PLO Achievement Analysis</h3>
                    <p class="text-gray-600 mb-4">Percentage represents the average achievement rate of CLOs mapped to each
                        PLO</p>

                    <div class="overflow-x-auto shadow rounded-lg">
                        <table class="min-w-full bg-white">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="py-3 px-4 text-left text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                        CLO</th>
                                    <th
                                        class="py-3 px-4 text-center text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                        CLO Achievement</th>
                                    @foreach ($plos as $plo)
                                        <th
                                            class="py-3 px-4 text-center text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 bg-gray-50">
                                            PLO {{ $plo->id }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($clos as $clo)
                                    <tr class="hover:bg-gray-50">
                                        <th class="py-3 px-4 text-left font-semibold">CLO{{ $clo->clo_number }}</th>
                                        <td class="py-3 px-4 text-center">
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm">
                                                {{ $clo_achievement[$clo->id] }}%
                                            </span>
                                        </td>
                                        @foreach ($plos as $plo)
                                            <td class="py-3 px-4 text-center">
                                                @if (isset($clo_plo_mappings[$clo->id]) && in_array($plo->id, $clo_plo_mappings[$clo->id]))
                                                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm">
                                                        {{ $clo_achievement[$clo->id] }}%
                                                    </span>
                                                @else
                                                    <span class="text-gray-400">-</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                <tr class="bg-gray-100 font-bold">
                                    <td class="py-3 px-4" colspan="2">PLOs Overall Achievement</td>
                                    @foreach ($plos as $plo)
                                        <td class="py-3 px-4 text-center">
                                            @php
                                                $plo_average =
                                                    $plo_counts[$plo->id] > 0
                                                        ? round($plo_totals[$plo->id] / $plo_counts[$plo->id])
                                                        : 101;
                                                $grade = '';
                                                if ($plo_average == 101) {
                                                    $grade = '';
												}elseif ($plo_average >= 50) {
                                                    $grade = '(Achieved)';
                                                /*} elseif ($plo_average >= 80) {
                                                    $grade = 'A';
                                                } elseif ($plo_average >= 75) {
                                                    $grade = 'A-';
                                                } elseif ($plo_average >= 70) {
                                                    $grade = 'B+';
                                                } elseif ($plo_average >= 65) {
                                                    $grade = 'B';
                                                } elseif ($plo_average >= 60) {
                                                    $grade = 'B-';
                                                } elseif ($plo_average >= 55) {
                                                    $grade = 'C+';
                                                } elseif ($plo_average >= 50) {
                                                    $grade = 'C';*/
                                                } else {
                                                    $grade = '(Not Achieved)';
                                                }
											
                                            @endphp
											
                                            <span class="text-orange-600"> {{ $plo_average == 101 ? '' : $plo_average . '%' }}
                                                {{ $grade }}
                                            </span>
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
				</div>

            <!-- Back to Top Button -->
            <button onclick="window.scrollTo({top: 0, behavior: 'smooth'})"
                class="fixed bottom-6 right-6 bg-orange-500 text-white p-3 rounded-full shadow-lg hover:bg-orange-600 transition">
                <i class="fas fa-arrow-up"></i>
            </button>
        </div>
 
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize with Grade tab active
           // switchTab('grade');

            // Grade Distribution Chart
            const ctx = document.getElementById('gradeChart').getContext('2d');
            const gradeChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json(array_keys($grades)),
                    datasets: [{
                        label: 'Number of Students',
                        data: @json(array_values($grades)),
                        backgroundColor: [
                            'rgba(34, 197, 94, 0.8)', // A*
                            'rgba(59, 130, 246, 0.8)', // A
                            'rgba(168, 85, 247, 0.8)', // B
                            'rgba(245, 158, 11, 0.8)', // C
                            'rgba(239, 68, 68, 0.8)', // D
                            'rgba(107, 114, 128, 0.8)' // F
                        ],
                        borderColor: [
                            'rgba(34, 197, 94, 1)',
                            'rgba(59, 130, 246, 1)',
                            'rgba(168, 85, 247, 1)',
                            'rgba(245, 158, 11, 1)',
                            'rgba(239, 68, 68, 1)',
                            'rgba(107, 114, 128, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Students'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Grades'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: true,
                            text: 'Student Grade Distribution'
                        }
                    }
                }
            });
        });

       /* function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });

            // Show selected tab
            document.getElementById(`${tabName}-tab`).classList.remove('hidden');

            // Update active tab styling
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('bg-orange-100', 'text-orange-600');
                button.classList.add('text-gray-600', 'hover:bg-gray-100');
            });

            // Add active styling manually based on tabName
            const tabButtons = {
                grade: 0,
                clo: 1,
                plo: 2,
            };

            const index = tabButtons[tabName];
            const button = document.querySelectorAll('.tab-button')[index];
            if (button) {
                button.classList.add('bg-orange-100', 'text-orange-600');
                button.classList.remove('text-gray-600', 'hover:bg-gray-100');
            }
        }*/
    </script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>async function saveAsPDF() { 
		document.querySelectorAll('.hide-in-pdf').forEach(el => { 
			el.style.display = 'none'; 
		}); 
		
		document.querySelectorAll('.pdf-show').forEach(el2 => { 
			el2.style.display = 'block'; 
		}); 
		
		
		const { jsPDF } = window.jspdf; 
		const content = document.querySelector('.container.mx-auto.px-4.py-6'); 
		const canvas = await html2canvas(content, { scale: 2 }); 
		const imgData = canvas.toDataURL('image/png'); 
		const pdf = new jsPDF('p', 'mm', 'a4'); 
		const pageWidth = pdf.internal.pageSize.getWidth(); 
		const pageHeight = pdf.internal.pageSize.getHeight(); 
		const imgWidth = pageWidth; 
		const imgHeight = (canvas.height * imgWidth) / canvas.width; 
		let heightLeft = imgHeight; let position = 0; 
		// ✅ First page 
		pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight); 
		heightLeft -= pageHeight; 
		
		// ✅ Extra pages (ONLY if needed) 
		while (heightLeft > 0) { 
			position = heightLeft - imgHeight; 
			pdf.addPage(); 
			pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight); 
			heightLeft -= pageHeight; 
		} 
		pdf.save('analysis.pdf'); 
		document.querySelectorAll('.hide-in-pdf').forEach(el => { 
			el.style.display = 'block'; 
		}); 
		
		document.querySelectorAll('.pdf-show').forEach(el2 => { 
			el2.style.display = 'none'; 
		}); 
		
	} 
</script>
@endpush
