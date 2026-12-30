import { Head, Link } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index as patientsIndex } from '@/routes/patients';

type Vital = {
    recorded_at: string;
    temperature_c: string | null;
    pulse_rate: number | null;
    respiratory_rate: number | null;
    systolic_bp: number | null;
    diastolic_bp: number | null;
    oxygen_saturation: number | null;
    weight_kg: string | null;
    height_cm: string | null;
    pain_score: number | null;
};

type Visit = {
    id: string;
    started_at: string;
    status: string;
    emergency: boolean;
    is_revisit: boolean;
    payer: { name: string; type: string } | null;
    consultations: Array<{
        chief_complaint: string | null;
        history: string | null;
        examination: string | null;
        assessment: string | null;
        plan: string | null;
    }>;
    diagnoses: Array<{
        diagnosis: string;
        icd_code: string | null;
        type: string;
    }>;
    vitals: Vital[];
    prescriptions: Array<{
        id: string;
        medicine_name: string;
        dose: string | null;
        frequency: string | null;
        duration: string | null;
        status: string;
    }>;
    orders: Array<{ id: string; service: string | null; status: string }>;
    charges: Array<{
        id: string;
        service: string | null;
        amount: string;
        currency: string;
        status: string;
    }>;
};

type Props = {
    patient: {
        name: string;
        patient_number: string;
        sex: string | null;
        date_of_birth: string | null;
        age_years: number | null;
        age_estimated: boolean;
        phone: string | null;
        address: string | null;
        memberships: Array<{ payer: string | null; member_number: string }>;
    };
    summary: {
        total_visits: number;
        first_visit: string | null;
        last_visit: string | null;
    };
    visits: {
        data: Visit[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    canViewClinical: boolean;
    canViewReception: boolean;
};

const formatDate = (value: string | null) =>
    value === null ? '—' : new Date(value).toLocaleDateString();

function vitalsSummary(vital: Vital): string {
    return [
        vital.temperature_c && `Temp ${vital.temperature_c} °C`,
        vital.systolic_bp !== null &&
            vital.diastolic_bp !== null &&
            `BP ${vital.systolic_bp}/${vital.diastolic_bp}`,
        vital.pulse_rate !== null && `Pulse ${vital.pulse_rate}/min`,
        vital.respiratory_rate !== null && `RR ${vital.respiratory_rate}/min`,
        vital.oxygen_saturation !== null && `SpO₂ ${vital.oxygen_saturation}%`,
        vital.weight_kg && `Weight ${vital.weight_kg} kg`,
        vital.height_cm && `Height ${vital.height_cm} cm`,
        vital.pain_score !== null && `Pain ${vital.pain_score}/10`,
    ]
        .filter(Boolean)
        .join(' · ');
}

function Lines({ title, lines }: { title: string; lines: string[] }) {
    if (lines.length === 0) {
        return null;
    }

    return (
        <div>
            <h3 className="font-medium">{title}</h3>
            <ul className="list-disc pl-5">
                {lines.map((line, index) => (
                    <li key={index} className="whitespace-pre-wrap">
                        {line}
                    </li>
                ))}
            </ul>
        </div>
    );
}

export default function PatientHistory({
    patient,
    summary,
    visits,
    canViewClinical,
    canViewReception,
}: Props) {
    const identity: Array<[string, string | null]> = [
        ['Sex', patient.sex],
        [
            'Date of birth',
            patient.date_of_birth && formatDate(patient.date_of_birth),
        ],
        [
            'Age',
            patient.age_years === null
                ? null
                : `${patient.age_years}${patient.age_estimated ? ' (estimated)' : ''}`,
        ],
        ['Phone', patient.phone],
        ['Address', patient.address],
        [
            'Membership',
            patient.memberships
                .map((m) => `${m.payer ?? 'Payer'}: ${m.member_number}`)
                .join(', ') || null,
        ],
    ];

    return (
        <>
            <Head title={`History · ${patient.name}`} />

            <div className="grid gap-6">
                <PageHeader
                    title={patient.name}
                    description={patient.patient_number}
                    actions={
                        canViewReception && (
                            <Button variant="outline" asChild>
                                <Link href={patientsIndex()}>
                                    Back to reception
                                </Link>
                            </Button>
                        )
                    }
                />

                <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    {identity
                        .filter(([, value]) => value)
                        .map(([label, value]) => (
                            <div key={label} className="flex gap-1">
                                <dt className="text-muted-foreground">
                                    {label}:
                                </dt>
                                <dd>{value}</dd>
                            </div>
                        ))}
                </dl>

                <div className="grid gap-3 sm:grid-cols-3">
                    {[
                        ['Total visits', String(summary.total_visits)],
                        ['First visit', formatDate(summary.first_visit)],
                        ['Last visit', formatDate(summary.last_visit)],
                    ].map(([label, value]) => (
                        <Card key={label} className="gap-2 py-4">
                            <CardHeader>
                                <CardTitle className="text-sm text-muted-foreground">
                                    {label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="text-2xl font-semibold">
                                {value}
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {!canViewClinical && (
                    <p className="text-sm text-muted-foreground">
                        Clinical details are visible to clinical staff only.
                    </p>
                )}

                {visits.data.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No visits are recorded.
                    </p>
                )}

                <ol className="grid gap-4">
                    {visits.data.map((visit) => (
                        <li key={visit.id}>
                            <Card>
                                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                                    <CardTitle>
                                        {new Date(
                                            visit.started_at,
                                        ).toLocaleString()}
                                    </CardTitle>
                                    <div className="flex flex-wrap gap-2">
                                        <Badge variant="secondary">
                                            {visit.status}
                                        </Badge>
                                        <Badge variant="outline">
                                            {visit.payer
                                                ? `${visit.payer.name} (${visit.payer.type})`
                                                : 'No payer'}
                                        </Badge>
                                        {visit.emergency && (
                                            <Badge variant="destructive">
                                                Emergency
                                            </Badge>
                                        )}
                                        {visit.is_revisit && (
                                            <Badge variant="outline">
                                                Revisit
                                            </Badge>
                                        )}
                                    </div>
                                </CardHeader>
                                <CardContent className="grid gap-3 text-sm">
                                    <Lines
                                        title="Diagnoses"
                                        lines={visit.diagnoses.map(
                                            (d) =>
                                                `${d.diagnosis}${d.icd_code ? ` (${d.icd_code})` : ''} · ${d.type}`,
                                        )}
                                    />
                                    {visit.consultations.map((note, index) => (
                                        <div key={index} className="grid gap-1">
                                            {[
                                                [
                                                    'Chief complaint',
                                                    note.chief_complaint,
                                                ],
                                                ['History', note.history],
                                                [
                                                    'Examination',
                                                    note.examination,
                                                ],
                                                ['Assessment', note.assessment],
                                                ['Plan', note.plan],
                                            ]
                                                .filter(([, text]) => text)
                                                .map(([label, text]) => (
                                                    <p
                                                        key={label}
                                                        className="whitespace-pre-wrap"
                                                    >
                                                        <strong>
                                                            {label}:
                                                        </strong>{' '}
                                                        {text}
                                                    </p>
                                                ))}
                                        </div>
                                    ))}
                                    <Lines
                                        title="Vitals"
                                        lines={visit.vitals.map(vitalsSummary)}
                                    />
                                    <Lines
                                        title="Prescriptions"
                                        lines={visit.prescriptions.map((p) =>
                                            [
                                                p.medicine_name,
                                                p.dose,
                                                p.frequency,
                                                p.duration,
                                                p.status,
                                            ]
                                                .filter(Boolean)
                                                .join(' · '),
                                        )}
                                    />
                                    <Lines
                                        title="Lab tests"
                                        lines={visit.orders.map(
                                            (o) =>
                                                `${o.service ?? 'Test'} · ${o.status}`,
                                        )}
                                    />
                                    <Lines
                                        title="Charges"
                                        lines={visit.charges.map(
                                            (c) =>
                                                `${c.service ?? 'Service'} · ${c.currency} ${c.amount} · ${c.status}`,
                                        )}
                                    />
                                </CardContent>
                            </Card>
                        </li>
                    ))}
                </ol>

                {visits.last_page > 1 && (
                    <nav className="flex items-center justify-between gap-3">
                        {visits.prev_page_url ? (
                            <Button variant="outline" asChild>
                                <Link href={visits.prev_page_url}>Newer</Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        <span className="text-sm text-muted-foreground">
                            Page {visits.current_page} of {visits.last_page}
                        </span>
                        {visits.next_page_url ? (
                            <Button variant="outline" asChild>
                                <Link href={visits.next_page_url}>Older</Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

PatientHistory.layout = {
    breadcrumbs: [{ title: 'Patient history', href: '#' }],
};
